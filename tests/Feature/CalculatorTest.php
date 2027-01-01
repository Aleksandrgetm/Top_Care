<?php

namespace Tests\Feature;

use App\Mail\ContactAutoReplyMail;
use App\Mail\NewContactRequestMail;
use App\Models\CalculatorCategory;
use App\Models\CalculatorItem;
use App\Models\CalculatorSection;
use App\Models\User;
use App\Support\Calculator;
use App\Support\CalculatorPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CalculatorTest extends TestCase
{
    use RefreshDatabase;

    private function item(string $code): CalculatorItem
    {
        return CalculatorItem::query()->where('code', $code)->firstOrFail();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_migration_imports_the_2027_price_list(): void
    {
        $this->assertSame(13, CalculatorCategory::count());
        $this->assertSame(65, CalculatorSection::count());
        $this->assertSame(288, CalculatorItem::count());

        $drain = $this->item('9.8.5');
        $this->assertSame('Dušas trapa vai līnijteknes montāža', $drain->title);
        $this->assertSame('140.00', $drain->price);
        $this->assertSame('gab.', $drain->unit);
        $this->assertSame('bez', $drain->materials);

        $this->assertSame('from', $this->item('1.8.1')->price_type);
        $this->assertSame('included', $this->item('1.7.3')->price_type);
        $this->assertSame('pēc līguma', $this->item('13.4.1')->price_note);
    }

    public function test_public_page_renders_prices_for_crawlers(): void
    {
        $response = $this->get('/kalkulators')->assertOk();

        $response->assertSee('<link rel="canonical" href="https://topcare.lv/kalkulators">', false);
        $response->assertSee('Dušas trapa vai līnijteknes montāža');
        $response->assertSee('no 65,00');
        $response->assertSee('window.TopCareCalculator', false);
        $this->assertStringContainsString('<loc>https://topcare.lv/kalkulators</loc>', $this->get('/sitemap.xml')->getContent());
    }

    public function test_hidden_items_are_not_public(): void
    {
        $this->item('9.8.5')->update(['is_active' => false]);
        CalculatorCategory::where('number', '08')->update(['is_active' => false]);

        $this->get('/kalkulators')
            ->assertOk()
            ->assertDontSee('Dušas trapa vai līnijteknes montāža')
            ->assertDontSee('Industriālā alpīnista darbs');
    }

    public function test_estimate_is_calculated_on_the_server(): void
    {
        $estimate = Calculator::estimate([
            $this->item('1.1.2')->id => 50,      // 7,50 €/m²
            $this->item('9.8.5')->id => 1.5,     // 140 €/gab.
            $this->item('1.8.1')->id => 10,      // no 65 €/m²
            $this->item('4.3.3')->id => 1,       // pēc tāmes
        ], 21);

        $this->assertSame(375.0 + 210.0 + 650.0, $estimate['net']);
        $this->assertSame(259.35, $estimate['vat']);
        $this->assertSame(1494.35, $estimate['gross']);
        $this->assertTrue($estimate['has_from']);
        $this->assertCount(3, $estimate['lines']);
        $this->assertCount(1, $estimate['on_request']);
    }

    public function test_request_is_emailed_with_server_prices(): void
    {
        Mail::fake();

        $this->postJson('/kalkulators/pieprasijums', [
            'name' => 'Jānis',
            'phone' => '+371 20000000',
            'email' => 'janis@example.com',
            'comment' => 'Jūrmala, pavasarī',
            'with_vat' => true,
            'items' => [
                ['id' => $this->item('9.8.5')->id, 'quantity' => 2],
            ],
        ])->assertOk()->assertJson(['success' => true, 'total' => 280]);

        Mail::assertSent(NewContactRequestMail::class, function (NewContactRequestMail $mail) {
            return $mail->hasTo('topcare.lv@gmail.com')
                && str_contains($mail->data['message'], 'Dušas trapa vai līnijteknes montāža — 2 gab. × 140,00 € = 280,00 €')
                && str_contains($mail->data['message'], 'Kopā ar PVN: 338,80 €')
                && str_contains($mail->data['message'], 'Jūrmala, pavasarī');
        });
        Mail::assertSent(ContactAutoReplyMail::class, fn ($mail) => $mail->hasTo('janis@example.com'));
    }

    public function test_selection_can_be_downloaded_as_pdf(): void
    {
        $response = $this->postJson('/kalkulators/pdf', [
            'with_vat' => true,
            'items' => [
                ['id' => $this->item('9.8.5')->id, 'quantity' => 1.5],
                ['id' => $this->item('4.3.3')->id, 'quantity' => 1],
            ],
        ])->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('attachment; filename="top-care-aprekins-', $response->headers->get('Content-Disposition'));
    }

    public function test_pdf_contains_the_estimate(): void
    {
        $estimate = Calculator::estimate([
            $this->item('9.8.5')->id => 1.5,
            $this->item('4.3.3')->id => 1,
        ], 21);

        $html = CalculatorPdf::html($estimate, Calculator::settings(), true);

        foreach (['Dušas trapa vai līnijteknes montāža', '1,5', '210,00 €', '254,10 €', 'pēc tāmes'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Kopā ar PVN', CalculatorPdf::html($estimate, Calculator::settings(), false));
    }

    public function test_pdf_needs_a_selection(): void
    {
        $this->postJson('/kalkulators/pdf', ['items' => []])->assertStatus(422)->assertJsonValidationErrors(['items']);
        $this->postJson('/kalkulators/pdf', ['items' => [['id' => 999999, 'quantity' => 1]]])->assertStatus(422);
    }

    public function test_request_validation_returns_json_errors(): void
    {
        Mail::fake();

        $this->postJson('/kalkulators/pieprasijums', ['items' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone', 'items']);

        $this->postJson('/kalkulators/pieprasijums', [
            'name' => 'Jānis',
            'phone' => '20000000',
            'items' => [['id' => 999999, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);

        Mail::assertNothingSent();
    }

    public function test_admin_pages_require_admin(): void
    {
        $this->get('/admin/calculator')->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get('/admin/calculator')
            ->assertStatus(403);
    }

    public function test_admin_can_edit_prices_and_add_items(): void
    {
        $admin = $this->admin();
        $category = CalculatorCategory::where('number', '09')->firstOrFail();
        $drain = $this->item('9.8.5');

        $this->actingAs($admin)->get('/admin/calculator')->assertOk()->assertSee('Vannas istabas renovācija');
        $page = $this->actingAs($admin)->get("/admin/calculator/categories/{$category->id}")->assertOk();
        $page->assertSee('Dušas trapa vai līnijteknes montāža');

        // Save the whole category form with one price changed.
        $category->load('sections.items');
        $payload = [
            'number' => $category->number,
            'title' => $category->title,
            'description' => $category->description,
            'sort_order' => $category->sort_order,
            'is_active' => '1',
            'sections' => [],
            'items' => [],
        ];
        foreach ($category->sections as $section) {
            $payload['sections'][$section->id] = ['code' => $section->code, 'title' => $section->title, 'sort_order' => $section->sort_order, 'is_active' => '1'];
            foreach ($section->items as $item) {
                $payload['items'][$item->id] = [
                    'code' => $item->code, 'title' => $item->title, 'unit' => $item->unit,
                    'materials' => $item->materials ?? '', 'price_type' => $item->price_type,
                    'price' => $item->price, 'price_note' => $item->price_note,
                    'sort_order' => $item->sort_order, 'is_active' => '1',
                ];
            }
        }
        $payload['items'][$drain->id]['price'] = '155.50';

        $this->actingAs($admin)
            ->put("/admin/calculator/categories/{$category->id}", $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('155.50', $drain->fresh()->price);

        // Add a custom item.
        $this->actingAs($admin)->post("/admin/calculator/sections/{$drain->calculator_section_id}/items", [
            'code' => '9.8.99',
            'title' => 'Dvieļu žāvētāja montāža',
            'unit' => 'gab.',
            'materials' => 'bez',
            'price_type' => 'fixed',
            'price' => '45',
        ])->assertRedirect();
        $this->assertSame('45.00', $this->item('9.8.99')->price);
        $this->get('/kalkulators')->assertSee('Dvieļu žāvētāja montāža')->assertSee('155,50');
    }

    public function test_admin_cannot_save_items_of_another_category(): void
    {
        $category = CalculatorCategory::where('number', '01')->firstOrFail();
        $foreign = $this->item('9.8.5');

        $this->actingAs($this->admin())->put("/admin/calculator/categories/{$category->id}", [
            'title' => 'Bruģēšana', 'sort_order' => 10, 'is_active' => '1',
            'items' => [$foreign->id => ['title' => 'X', 'unit' => 'm', 'price_type' => 'fixed', 'price' => 1, 'sort_order' => 1]],
        ])->assertStatus(422);

        $this->assertSame('140.00', $foreign->fresh()->price);
    }

    public function test_priced_items_need_a_price(): void
    {
        $section = $this->item('9.8.5')->section;

        $this->actingAs($this->admin())
            ->post("/admin/calculator/sections/{$section->id}/items", ['title' => 'X', 'unit' => 'gab.', 'price_type' => 'fixed'])
            ->assertSessionHasErrors('price');

        $this->actingAs($this->admin())
            ->post("/admin/calculator/sections/{$section->id}/items", ['title' => 'Pēc tāmes darbs', 'unit' => 'obj.', 'price_type' => 'on_request', 'price_note' => 'pēc tāmes'])
            ->assertSessionHasNoErrors();
    }

    public function test_bulk_price_change(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/calculator/prices/adjust', ['percent' => '10', 'round_to' => '0.5'])
            ->assertRedirect();

        $this->assertSame('154.00', $this->item('9.8.5')->price);      // 140 × 1,1
        $this->assertSame('8.50', $this->item('1.1.2')->price);        // 7,50 × 1,1 = 8,25 → 8,50
        $this->assertSame('71.50', $this->item('1.8.1')->price);       // "from" prices change too
        $this->assertNull($this->item('1.7.3')->price);                // included stays empty
    }

    public function test_bulk_price_change_for_one_category(): void
    {
        $paving = CalculatorCategory::where('number', '01')->firstOrFail();

        $this->actingAs($this->admin())
            ->post('/admin/calculator/prices/adjust', ['percent' => '-10', 'round_to' => '0', 'category_id' => $paving->id])
            ->assertRedirect();

        $this->assertSame('6.75', $this->item('1.1.2')->price);
        $this->assertSame('140.00', $this->item('9.8.5')->price);
    }

    public function test_admin_settings_change_page_texts(): void
    {
        $this->actingAs($this->admin())->put('/admin/calculator/settings', [
            'title' => 'Izmaksu kalkulators',
            'intro' => 'Jauns ievads',
            'disclaimer' => 'Orientējoši',
            'vat_note' => 'Bez PVN',
            'vat_rate' => '21',
            'valid_text' => '2027',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get('/kalkulators')->assertSee('Jauns ievads')->assertSee('Orientējoši');
        $this->assertSame('Izmaksu kalkulators', Calculator::settings()['title']);
    }
}
