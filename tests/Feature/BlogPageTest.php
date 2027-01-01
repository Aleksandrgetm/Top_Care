<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BlogPageTest extends TestCase
{
    private const API = 'https://app.trysoro.com/api/embed/196e495d-baa3-42d0-8199-d834317c2cf0';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function fakeSoro(): void
    {
        Http::fake([
            self::API.'/articles/brugesanas-darbu-cenas' => Http::response([
                'id' => '1',
                'slug' => 'brugesanas-darbu-cenas',
                'title' => 'Bruģēšanas darbu cenas un izmaksu faktori',
                'excerpt' => 'Bruģēšanas darbu cenas nosaka pamatnes sagatavošana.',
                'isoDate' => '2026-10-31T14:38:28.898+00:00',
                'image' => 'https://example.supabase.co/brugis.webp',
                'content' => '<p>Teksts par bruģi.</p><script>alert(1)</script><p onclick="x()">Otrais</p><a href="javascript:alert(1)">x</a>',
            ]),
            self::API.'/articles/*' => Http::response(['error' => 'not found'], 404),
            self::API.'/articles?page=1' => Http::response([
                'page' => 1, 'totalPages' => 2,
                'articles' => [['slug' => 'brugesanas-darbu-cenas', 'isoDate' => '2026-10-31T14:38:28.898+00:00']],
            ]),
            self::API.'/articles?page=2' => Http::response([
                'page' => 2, 'totalPages' => 2,
                'articles' => [['slug' => 'kapec-plaisa-sienu-apmetums', 'isoDate' => '2026-12-01T01:21:33.787+00:00']],
            ]),
        ]);
    }

    public function test_article_has_its_own_server_metadata_canonical_and_text(): void
    {
        $this->fakeSoro();

        $this->get('/blogs?post=brugesanas-darbu-cenas')->assertOk()
            ->assertSee('<title>Bruģēšanas darbu cenas un izmaksu faktori | Top Care Group</title>', false)
            ->assertSee('<link rel="canonical" href="https://topcare.lv/blogs?post=brugesanas-darbu-cenas">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('<h1>Bruģēšanas darbu cenas un izmaksu faktori</h1>', false)
            ->assertSee('<p>Teksts par bruģi.</p>', false)
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onclick', false);
    }

    public function test_article_with_latvian_letters_in_its_slug(): void
    {
        $slug = 'bruģesanas-uznemumi-riga-atsauksmes';
        $encoded = rawurlencode($slug);
        Http::fake([
            self::API.'/articles/'.$encoded => Http::response(['slug' => $slug, 'title' => 'Bruģēšanas uzņēmumi', 'content' => '<p>Teksts</p>']),
            self::API.'/articles/*' => Http::response(['error' => 'not found'], 404),
            self::API.'/articles?page=1' => Http::response(['page' => 1, 'totalPages' => 1, 'articles' => [['slug' => $slug]]]),
        ]);

        $this->get('/blogs?post='.$encoded)->assertOk()
            ->assertSee('<link rel="canonical" href="https://topcare.lv/blogs?post='.$encoded.'">', false);
        $this->get('/sitemap.xml')->assertSee('<loc>https://topcare.lv/blogs?post='.$encoded.'</loc>', false);
        $this->get('/blogs?post=brugesanas-uznemumi-riga-atsauksmes')->assertNotFound();
    }

    public function test_unknown_or_malformed_article_is_404(): void
    {
        $this->fakeSoro();

        foreach (['?post=nav-tada', '?post=', '?post[]=example', '?post=../etc'] as $query) {
            $this->get('/blogs'.$query)->assertNotFound();
        }
    }

    public function test_article_falls_back_without_canonical_when_soro_is_down(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $this->get('/blogs?post=brugesanas-darbu-cenas')->assertOk()
            ->assertDontSee('rel="canonical"', false)
            ->assertSee('<title>Blogs | Jaunumi un noderīgi raksti | Top Care Group</title>', false);
    }

    public function test_list_tracking_parameters_do_not_change_its_canonical(): void
    {
        $this->get('/blogs?utm_source=test')->assertOk()
            ->assertSee('<link rel="canonical" href="https://topcare.lv/blogs">', false);
    }

    public function test_other_pages_keep_their_canonical_even_with_a_post_parameter(): void
    {
        $this->get('/pakalpojumi?post=example')->assertOk()
            ->assertSee('<link rel="canonical" href="https://topcare.lv/pakalpojumi">', false);
    }

    public function test_blog_has_server_rendered_metadata(): void
    {
        $this->get('/blogs')->assertOk()
            ->assertSee('<title>Blogs | Jaunumi un noderīgi raksti | Top Care Group</title>', false)
            ->assertSee('Padomi, aktualitātes un noderīga informācija par būvniecību, renovāciju un īpašumu uzturēšanu.')
            ->assertDontSee('https://app.trysoro.com/api/embed/');
    }

    public function test_sitemap_lists_pages_without_fake_dates_and_every_article(): void
    {
        $this->fakeSoro();

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('<loc>https://topcare.lv/</loc>', false)
            ->assertSee('<loc>https://topcare.lv/blogs</loc>', false)
            ->assertSee('<loc>https://topcare.lv/pakalpojumi/brugesana</loc>', false)
            ->assertSee('<loc>https://topcare.lv/blogs?post=brugesanas-darbu-cenas</loc>', false)
            ->assertSee('<loc>https://topcare.lv/blogs?post=kapec-plaisa-sienu-apmetums</loc>', false)
            ->assertSee('<lastmod>2026-10-31</lastmod>', false)
            ->assertDontSee('<lastmod>'.now()->toDateString().'</lastmod>', false);
    }
}
