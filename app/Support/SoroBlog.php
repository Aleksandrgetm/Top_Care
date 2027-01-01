<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Server-side read of the Soro blog, so search engines and link previews get
 * each article's title, description, canonical and text without running JS.
 * Every failure returns null: the page then falls back to the JS embed only.
 */
class SoroBlog
{
    /** @return list<array<string, mixed>>|null */
    public function articles(): ?array
    {
        return $this->remember('soro.articles', function () {
            $articles = [];
            $page = 1;

            do {
                $data = $this->get('/articles', ['page' => $page]);

                if (! is_array($data) || ! is_array($data['articles'] ?? null)) {
                    return null;
                }

                array_push($articles, ...$data['articles']);
                $totalPages = (int) ($data['totalPages'] ?? 1);
                $page++;
            } while ($page <= min($totalPages, 20));

            return array_values(array_filter($articles, fn ($a) => is_string($a['slug'] ?? null) && $a['slug'] !== ''));
        });
    }

    /**
     * @return array<string, mixed>|false|null the article, false when Soro says it does not exist, null when Soro is unreachable
     */
    public function article(string $slug): array|false|null
    {
        // Soro slugs can contain Latvian letters, e.g. "bruģesanas-…".
        if (! preg_match('/^[\p{Ll}\p{N}][\p{Ll}\p{N}-]{0,190}$/Du', $slug)) {
            return false;
        }

        // Hashed: MySQL's cache table treats "ģ" and "g" as the same key.
        return $this->remember('soro.article.'.sha1($slug), function () use ($slug) {
            $response = $this->request('/articles/'.rawurlencode($slug));

            if ($response === null) {
                return null;
            }

            if ($response->status() === 404) {
                return false;
            }

            $data = $response->successful() ? $response->json() : null;

            return is_array($data) && ($data['slug'] ?? null) === $slug ? $data : null;
        });
    }

    /** Keeps the article's own markup but drops scripts, styles, event handlers and javascript: links. */
    public static function sanitize(string $html): string
    {
        $allowed = '<p><br><h2><h3><h4><ul><ol><li><strong><b><em><i><a><blockquote><table><thead><tbody><tr><th><td><img><figure><figcaption>';
        $html = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = strip_tags($html, $allowed);
        $html = preg_replace('#\s(on\w+|style|class|id)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html) ?? '';

        return preg_replace('#\s(href|src)\s*=\s*(["\']?)\s*(javascript|data|vbscript):[^"\'>\s]*\2#i', '', $html) ?? '';
    }

    private function remember(string $key, callable $load): mixed
    {
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached;
        }

        $value = $load();

        // Cache real answers only; an outage is retried on the next request.
        if ($value !== null) {
            Cache::put($key, $value, now()->addMinutes((int) config('seo.soro.cache_minutes', 60)));
        }

        return $value;
    }

    private function get(string $path, array $query = []): mixed
    {
        $response = $this->request($path, $query);

        return $response?->successful() ? $response->json() : null;
    }

    private function request(string $path, array $query = []): ?\Illuminate\Http\Client\Response
    {
        try {
            return Http::acceptJson()->timeout(4)->connectTimeout(3)
                ->get(config('seo.soro.api').$path, $query);
        } catch (Throwable) {
            return null;
        }
    }
}
