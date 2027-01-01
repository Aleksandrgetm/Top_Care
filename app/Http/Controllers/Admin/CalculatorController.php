<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalculatorCategory;
use App\Models\CalculatorItem;
use App\Models\CalculatorSection;
use App\Support\Calculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CalculatorController extends Controller
{
    public function index(): View
    {
        return view('admin.calculator.index', [
            'settings' => Calculator::settings(),
            'categories' => CalculatorCategory::query()
                ->orderBy('sort_order')->orderBy('id')
                ->withCount('sections')
                ->get()
                ->each(fn ($c) => $c->items_count = CalculatorItem::query()
                    ->whereHas('section', fn ($q) => $q->where('calculator_category_id', $c->id))->count()),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'disclaimer' => ['nullable', 'string', 'max:2000'],
            'vat_note' => ['nullable', 'string', 'max:255'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'valid_text' => ['nullable', 'string', 'max:255'],
            'pricelist_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'remove_pdf' => ['nullable', 'boolean'],
        ]);

        $current = Calculator::settings()['pricelist_pdf'];
        $pdf = $current;

        if ($request->boolean('remove_pdf') || $request->hasFile('pricelist_pdf')) {
            if (is_string($current) && str_starts_with($current, 'pricelist/')) {
                Storage::disk('public')->delete($current);
            }
            $pdf = null;
        }

        if ($request->hasFile('pricelist_pdf')) {
            $pdf = $request->file('pricelist_pdf')->storeAs('pricelist', 'top-care-cenradis-'.now()->format('YmdHis').'.pdf', 'public');
        }

        Calculator::saveSettings([
            'title' => $data['title'],
            'intro' => $data['intro'] ?? '',
            'disclaimer' => $data['disclaimer'] ?? '',
            'vat_note' => $data['vat_note'] ?? '',
            'vat_rate' => (string) $data['vat_rate'],
            'valid_text' => $data['valid_text'] ?? '',
            'pricelist_pdf' => $pdf,
        ]);

        return back()->with('status', 'Calculator settings saved.');
    }

    public function adjustPrices(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'percent' => ['required', 'numeric', 'min:-90', 'max:500', 'not_in:0'],
            'round_to' => ['required', Rule::in(['0', '0.1', '0.5', '1'])],
            'category_id' => ['nullable', 'integer', 'exists:calculator_categories,id'],
        ]);

        $changed = Calculator::adjustPrices((float) $data['percent'], (float) $data['round_to'], $data['category_id'] ?? null);

        return back()->with('status', "Prices changed by {$data['percent']}%: {$changed} items updated.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'number' => ['nullable', 'string', 'max:10'],
            'title' => ['required', 'string', 'max:255'],
        ]);

        $category = CalculatorCategory::create([
            ...$data,
            'sort_order' => ((int) CalculatorCategory::max('sort_order')) + 10,
        ]);

        return redirect()->route('admin.calculator.categories.edit', $category)
            ->with('status', 'Category created. Add a section and items below.');
    }

    public function editCategory(CalculatorCategory $category): View
    {
        $category->load('sections.items');

        return view('admin.calculator.category', [
            'category' => $category,
            'priceTypes' => CalculatorItem::PRICE_TYPES,
            'materials' => CalculatorItem::MATERIALS,
        ]);
    }

    /** Saves the category, every section and every item on the page in one go. */
    public function updateCategory(Request $request, CalculatorCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'number' => ['nullable', 'string', 'max:10'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'sections' => ['array'],
            'sections.*.code' => ['nullable', 'string', 'max:20'],
            'sections.*.title' => ['nullable', 'string', 'max:255'],
            'sections.*.sort_order' => ['required', 'integer', 'min:0'],
            'sections.*.is_active' => ['nullable', 'boolean'],
            'items' => ['array'],
            'items.*.code' => ['nullable', 'string', 'max:20'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.materials' => ['nullable', Rule::in(['ar', 'bez', ''])],
            'items.*.price_type' => ['required', Rule::in(array_keys(CalculatorItem::PRICE_TYPES))],
            'items.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'required_if:items.*.price_type,fixed,from'],
            'items.*.price_note' => ['nullable', 'string', 'max:255'],
            'items.*.sort_order' => ['required', 'integer', 'min:0'],
            'items.*.is_active' => ['nullable', 'boolean'],
        ], [
            'items.*.price.required_if' => 'A price is required for "Price" and "From" items.',
        ]);

        DB::transaction(function () use ($category, $data, $request) {
            $category->update([
                'number' => $data['number'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'sort_order' => $data['sort_order'],
                'is_active' => $request->boolean('is_active'),
            ]);

            $sectionIds = $category->sections()->pluck('id')->all();

            foreach ($data['sections'] ?? [] as $id => $section) {
                abort_unless(in_array((int) $id, $sectionIds, true), 422);
                CalculatorSection::whereKey($id)->update([
                    'code' => $section['code'] ?? null,
                    'title' => $section['title'] ?? null,
                    'sort_order' => $section['sort_order'],
                    'is_active' => (bool) ($section['is_active'] ?? false),
                ]);
            }

            $itemIds = CalculatorItem::whereIn('calculator_section_id', $sectionIds)->pluck('id')->all();

            foreach ($data['items'] ?? [] as $id => $item) {
                abort_unless(in_array((int) $id, $itemIds, true), 422);
                $priced = in_array($item['price_type'], ['fixed', 'from'], true);
                CalculatorItem::whereKey($id)->update([
                    'code' => $item['code'] ?? null,
                    'title' => $item['title'],
                    'unit' => $item['unit'],
                    'materials' => filled($item['materials'] ?? null) ? $item['materials'] : null,
                    'price_type' => $item['price_type'],
                    'price' => $priced ? $item['price'] : null,
                    'price_note' => $item['price_note'] ?? null,
                    'sort_order' => $item['sort_order'],
                    'is_active' => (bool) ($item['is_active'] ?? false),
                ]);
            }
        });

        return back()->with('status', 'Category saved.');
    }

    public function destroyCategory(CalculatorCategory $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('admin.calculator.index')->with('status', "Category \"{$category->title}\" deleted.");
    }

    public function storeSection(Request $request, CalculatorCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $section = $category->sections()->create([
            ...$data,
            'sort_order' => ((int) $category->sections()->max('sort_order')) + 10,
        ]);

        return redirect()->to(route('admin.calculator.categories.edit', $category).'#section-'.$section->id)
            ->with('status', 'Section added.');
    }

    public function destroySection(CalculatorSection $section): RedirectResponse
    {
        $category = $section->category;
        $section->delete();

        return redirect()->route('admin.calculator.categories.edit', $category)->with('status', 'Section deleted with its items.');
    }

    public function storeItem(Request $request, CalculatorSection $section): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'materials' => ['nullable', Rule::in(['ar', 'bez', ''])],
            'price_type' => ['required', Rule::in(array_keys(CalculatorItem::PRICE_TYPES))],
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'required_if:price_type,fixed,from'],
            'price_note' => ['nullable', 'string', 'max:255'],
        ]);

        $priced = in_array($data['price_type'], ['fixed', 'from'], true);

        $item = $section->items()->create([
            ...$data,
            'materials' => filled($data['materials'] ?? null) ? $data['materials'] : null,
            'price' => $priced ? $data['price'] : null,
            'sort_order' => ((int) $section->items()->max('sort_order')) + 10,
        ]);

        return redirect()->to(route('admin.calculator.categories.edit', $section->category).'#item-'.$item->id)
            ->with('status', "Item \"{$item->title}\" added.");
    }

    public function destroyItem(CalculatorItem $item): RedirectResponse
    {
        $category = $item->section->category;
        $item->delete();

        return redirect()->route('admin.calculator.categories.edit', $category)->with('status', "Item \"{$item->title}\" deleted.");
    }
}
