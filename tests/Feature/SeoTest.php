<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoTest extends TestCase
{
    public function test_www_redirects_once_to_the_main_host_keeping_path_and_query(): void
    {
        $this->get('http://www.topcare.lv/pakalpojumi?utm_source=x')
            ->assertStatus(301)
            ->assertRedirect('https://topcare.lv/pakalpojumi?utm_source=x');

        $this->get('https://www.topcare.lv/')
            ->assertStatus(301)
            ->assertRedirect('https://topcare.lv/');
    }

    public function test_trailing_slash_redirects_on_the_main_host(): void
    {
        // The test client trims trailing slashes, so send a raw request.
        $response = $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
            ->handle(\Illuminate\Http\Request::create('https://topcare.lv/pakalpojumi/?a=1'));

        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame('https://topcare.lv/pakalpojumi?a=1', $response->headers->get('Location'));
    }

    public function test_main_host_and_local_hosts_are_not_redirected(): void
    {
        $this->get('https://topcare.lv/pakalpojumi')->assertOk();
        $this->get('http://127.0.0.1:8000/pakalpojumi')->assertOk();
    }

    public function test_post_requests_on_www_are_not_redirected(): void
    {
        $response = $this->post('https://www.topcare.lv/contact', []);

        $this->assertNotSame(301, $response->getStatusCode());
    }

    public function test_canonical_always_names_the_main_host(): void
    {
        $this->get('http://127.0.0.1:8000/kontakti')->assertOk()
            ->assertSee('<link rel="canonical" href="https://topcare.lv/kontakti">', false)
            ->assertSee('<meta property="og:url" content="https://topcare.lv/kontakti">', false);
    }

    public function test_server_titles_keep_latvian_letters(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<title>Top Care Group | Būvniecība, renovācija un bruģēšana visā Latvijā</title>', false)
            ->assertSee('<h1>Uzticams partneris būvniecībā, renovācijā un īpašumu uzturēšanā</h1>', false)
            ->assertDontSee('Buvnieciba', false);
    }

    public function test_home_has_business_structured_data_and_social_image(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('"@type":"HomeAndConstructionBusiness"', false)
            ->assertSee('"telephone":"+37128842265"', false)
            ->assertSee('"addressLocality":"Jūrmala"', false)
            ->assertSee('<meta property="og:image" content="https://topcare.lv/images/og-image.jpg">', false);
    }

    public function test_paving_page_exists_with_service_schema(): void
    {
        $this->get('/pakalpojumi/brugesana')->assertOk()
            ->assertSee('<title>Bruģēšana un bruģa ieklāšana visā Latvijā | Top Care Group</title>', false)
            ->assertSee('<h1>Bruģēšana un bruģa ieklāšana visā Latvijā</h1>', false)
            ->assertSee('"@type":"Service"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_sitemap_still_works_when_soro_is_down(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('<loc>https://topcare.lv/pakalpojumi/brugesana</loc>', false);
    }
}
