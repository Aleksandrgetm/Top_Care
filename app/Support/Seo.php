<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Builds what welcome.blade.php puts in <head> and in the no-JS fallback. */
class Seo
{
    public static function url(string $path): string
    {
        return config('seo.base_url').($path === '/' ? '/' : $path);
    }

    public static function articleUrl(string $slug): string
    {
        return self::url('/blogs').'?post='.rawurlencode($slug);
    }

    /** @return array<string, mixed> */
    public static function forPage(string $path, array $meta): array
    {
        $jsonLd = [];

        if (in_array($path, ['/', '/kontakti', '/par-mums'], true)) {
            $jsonLd[] = self::business();
        }

        if ($path === '/') {
            $jsonLd[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => config('seo.organization.name'),
                'url' => self::url('/'),
                'inLanguage' => 'lv',
            ];
        }

        if ($path === '/pakalpojumi/brugesana') {
            $jsonLd[] = [
                '@context' => 'https://schema.org',
                '@type' => 'Service',
                'name' => 'Bruģēšana un bruģa ieklāšana',
                'serviceType' => 'Bruģēšana',
                'description' => $meta['description'],
                'url' => self::url($path),
                'areaServed' => ['@type' => 'Country', 'name' => 'Latvija'],
                'provider' => ['@id' => self::url('/').'#organization', '@type' => 'HomeAndConstructionBusiness', 'name' => config('seo.organization.name')],
            ];
        }

        if ($path !== '/') {
            $jsonLd[] = self::breadcrumbs($path, $meta['h1'] ?? $meta['title']);
        }

        return [
            'title' => $meta['title'],
            'description' => $meta['description'],
            'canonicalUrl' => self::url($path),
            'ogType' => 'website',
            'ogImage' => self::url(config('seo.og_image')),
            'jsonLd' => $jsonLd,
            'fallback' => [
                'h1' => $meta['h1'] ?? $meta['title'],
                'text' => $meta['description'],
                'html' => null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function forArticle(array $article): array
    {
        $url = self::articleUrl($article['slug']);
        $title = (string) ($article['title'] ?? '');
        $description = Str::limit(trim(strip_tags((string) ($article['excerpt'] ?? ''))), 160, '…');
        $image = is_string($article['image'] ?? null) ? $article['image'] : self::url(config('seo.og_image'));

        $posting = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $title,
            'description' => $description,
            'image' => $image,
            'datePublished' => $article['isoDate'] ?? null,
            'mainEntityOfPage' => $url,
            'inLanguage' => 'lv',
            'author' => ['@type' => 'Organization', 'name' => config('seo.organization.name'), 'url' => self::url('/')],
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('seo.organization.name'),
                'logo' => ['@type' => 'ImageObject', 'url' => self::url('/images/logo.png')],
            ],
        ]);

        return [
            'title' => Str::limit($title, 55, '…').' | Top Care Group',
            'description' => $description,
            'canonicalUrl' => $url,
            'ogType' => 'article',
            'ogImage' => $image,
            'jsonLd' => [$posting, self::breadcrumbs('/blogs', 'Blogs', [$title, $url])],
            'fallback' => [
                'h1' => $title,
                'text' => null,
                'html' => SoroBlog::sanitize((string) ($article['content'] ?? '')),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function business(): array
    {
        $org = config('seo.organization');

        return [
            '@context' => 'https://schema.org',
            '@type' => 'HomeAndConstructionBusiness',
            '@id' => self::url('/').'#organization',
            'name' => $org['name'],
            'legalName' => $org['legal_name'],
            'taxID' => $org['reg_no'],
            'url' => self::url('/'),
            'logo' => self::url('/images/logo.png'),
            'image' => self::url(config('seo.og_image')),
            'telephone' => $org['telephone'],
            'email' => $org['email'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $org['street'],
                'addressLocality' => $org['city'],
                'postalCode' => $org['postal_code'],
                'addressCountry' => 'LV',
            ],
            'areaServed' => ['@type' => 'Country', 'name' => 'Latvija'],
            'sameAs' => $org['same_as'],
            'hasOfferCatalog' => [
                '@type' => 'OfferCatalog',
                'name' => 'Pakalpojumi',
                'itemListElement' => array_map(fn (string $service) => [
                    '@type' => 'Offer',
                    'itemOffered' => ['@type' => 'Service', 'name' => $service],
                ], $org['services']),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function breadcrumbs(string $path, string $name, ?array $leaf = null): array
    {
        $items = [['Sākums', self::url('/')]];

        if (str_starts_with($path, '/pakalpojumi/')) {
            $items[] = ['Pakalpojumi', self::url('/pakalpojumi')];
        }

        $items[] = [$name, self::url($path)];

        if ($leaf) {
            $items[] = $leaf;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($item, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item[0],
                'item' => $item[1],
            ], $items, array_keys($items)),
        ];
    }
}
