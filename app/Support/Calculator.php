<?php

namespace App\Support;

use App\Models\CalculatorCategory;
use App\Models\CalculatorItem;
use App\Models\Page;
use Illuminate\Support\Facades\Schema;

/**
 * Everything the public calculator needs: the active price list, the page
 * texts the admin edits, and a server-side estimate (never trust the browser's sum).
 */
class Calculator
{
    public const PAGE_SLUG = 'kalkulators';

    public const DEFAULT_SETTINGS = [
        'title' => 'Būvdarbu un remonta izmaksu kalkulators',
        'intro' => 'Izvēlieties darbus, ievadiet apjomu un uzreiz redzēsiet aptuvenās izmaksas. Cenas no Top Care 2027. gada cenrāža.',
        'disclaimer' => 'Aprēķins ir orientējošs. Precīzu cenu nosakām pēc bezmaksas objekta apsekošanas un uzmērīšanas. Tāme derīga 30 dienas.',
        'vat_note' => 'Cenas EUR bez PVN.',
        'vat_rate' => '21',
        'valid_text' => 'Cenas spēkā 01.01.–31.12.2027',
        'pricelist_pdf' => null,
    ];

    public static function settings(): array
    {
        $content = Schema::hasTable('pages')
            ? (Page::query()->where('slug', self::PAGE_SLUG)->value('content') ?? [])
            : [];

        $settings = array_replace(self::DEFAULT_SETTINGS, array_filter(
            is_array($content) ? $content : [],
            fn ($v) => $v !== null && $v !== ''
        ));
        $settings['vat_rate'] = max(0, min(100, (float) str_replace(',', '.', (string) $settings['vat_rate'])));

        return $settings;
    }

    public static function saveSettings(array $values): void
    {
        $page = Page::firstOrNew(['slug' => self::PAGE_SLUG]);
        $page->title = $page->title ?: 'Kalkulators';
        $page->is_active = true;
        $page->content = array_replace($page->content ?? [], $values);
        $page->save();
    }

    /** Active categories → sections → items, shaped for the Vue page and the no-JS fallback. */
    public static function publicData(): array
    {
        if (! Schema::hasTable('calculator_categories')) {
            return [];
        }

        return CalculatorCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->with(['sections' => fn ($q) => $q->where('is_active', true),
                'sections.items' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->map(fn (CalculatorCategory $c) => [
                'id' => $c->id,
                'number' => $c->number,
                'title' => $c->title,
                'description' => $c->description,
                'sections' => $c->sections
                    ->filter(fn ($s) => $s->items->isNotEmpty())
                    ->map(fn ($s) => [
                        'id' => $s->id,
                        'code' => $s->code,
                        'title' => $s->title,
                        'items' => $s->items->map(fn (CalculatorItem $i) => [
                            'id' => $i->id,
                            'code' => $i->code,
                            'title' => $i->title,
                            'unit' => $i->unit,
                            'materials' => $i->materials,
                            'price_type' => $i->price_type,
                            'price' => $i->price !== null ? (float) $i->price : null,
                            'price_note' => $i->price_note,
                        ])->values()->all(),
                    ])->values()->all(),
            ])
            ->filter(fn ($c) => $c['sections'] !== [])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, float>  $quantities  item id => quantity
     * @return array{lines: list<array>, net: float, vat: float, gross: float, has_from: bool, on_request: list<array>}
     */
    public static function estimate(array $quantities, float $vatRate): array
    {
        $quantities = array_filter($quantities, fn ($q) => $q > 0);

        $items = CalculatorItem::query()
            ->whereIn('id', array_keys($quantities))
            ->where('is_active', true)
            ->whereHas('section', fn ($q) => $q->where('is_active', true)
                ->whereHas('category', fn ($q) => $q->where('is_active', true)))
            ->with('section.category')
            ->get()
            ->sortBy(fn ($i) => [$i->section->category->sort_order, $i->section->sort_order, $i->sort_order]);

        $lines = [];
        $onRequest = [];
        $netCents = 0;
        $hasFrom = false;

        foreach ($items as $item) {
            $qty = round((float) $quantities[$item->id], 2);
            $line = [
                'code' => $item->code,
                'title' => $item->title,
                'category' => $item->section->category->title,
                'unit' => $item->unit,
                'materials' => $item->materials,
                'quantity' => $qty,
                'price_type' => $item->price_type,
                'price' => $item->price !== null ? (float) $item->price : null,
                'price_note' => $item->price_note,
                'sum' => null,
            ];

            if ($item->isPriced()) {
                $cents = (int) round($qty * (float) $item->price * 100);
                $line['sum'] = round($cents / 100, 2);
                $netCents += $cents;
                $hasFrom = $hasFrom || $item->price_type === 'from';
                $lines[] = $line;
            } else {
                $onRequest[] = $line;
            }
        }

        $vatCents = (int) round($netCents * $vatRate / 100);

        return [
            'lines' => $lines,
            'on_request' => $onRequest,
            'net' => round($netCents / 100, 2),
            'vat' => round($vatCents / 100, 2),
            'gross' => round(($netCents + $vatCents) / 100, 2),
            'has_from' => $hasFrom,
        ];
    }

    public static function money(float $value): string
    {
        return number_format($value, 2, ',', ' ').' €';
    }

    public static function quantity(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
    }

    /** Plain-text estimate for the email to Top Care. */
    public static function estimateText(array $estimate, bool $withVat, float $vatRate, ?string $comment): string
    {
        $out = ["Aprēķins no kalkulatora topcare.lv/kalkulators:", ''];
        $category = null;

        foreach ($estimate['lines'] as $l) {
            if ($l['category'] !== $category) {
                $category = $l['category'];
                $out[] = mb_strtoupper($category);
            }
            $out[] = sprintf(
                '• %s %s — %s %s × %s%s = %s',
                $l['code'] ?? '',
                $l['title'],
                self::quantity($l['quantity']),
                $l['unit'],
                $l['price_type'] === 'from' ? 'no ' : '',
                self::money($l['price']),
                self::money($l['sum']),
            );
        }

        if ($estimate['on_request'] !== []) {
            $out[] = '';
            $out[] = 'Pēc tāmes / iekļauts:';
            foreach ($estimate['on_request'] as $l) {
                $out[] = sprintf('• %s %s — %s %s (%s)', $l['code'] ?? '', $l['title'], self::quantity($l['quantity']), $l['unit'], $l['price_note'] ?? 'pēc tāmes');
            }
        }

        $out[] = '';
        $out[] = 'Kopā bez PVN: '.($estimate['has_from'] ? 'no ' : '').self::money($estimate['net']);
        if ($withVat) {
            $out[] = 'PVN '.self::quantity($vatRate).'%: '.self::money($estimate['vat']);
            $out[] = 'Kopā ar PVN: '.($estimate['has_from'] ? 'no ' : '').self::money($estimate['gross']);
        }

        if (filled($comment)) {
            $out[] = '';
            $out[] = 'Klienta komentārs:';
            $out[] = $comment;
        }

        return implode("\n", $out);
    }

    /**
     * Changes every fixed / "from" price in scope by a percentage and rounds
     * to the given step (e.g. 0.5 €). Returns how many prices changed.
     */
    public static function adjustPrices(float $percent, float $roundTo, ?int $categoryId): int
    {
        $query = CalculatorItem::query()
            ->whereIn('price_type', ['fixed', 'from'])
            ->whereNotNull('price');

        if ($categoryId) {
            $query->whereHas('section', fn ($q) => $q->where('calculator_category_id', $categoryId));
        }

        $changed = 0;
        foreach ($query->get() as $item) {
            $new = (float) $item->price * (1 + $percent / 100);
            $new = $roundTo > 0 ? round($new / $roundTo) * $roundTo : round($new, 2);
            $new = max(0, round($new, 2));

            if ($new !== (float) $item->price) {
                $item->update(['price' => $new]);
                $changed++;
            }
        }

        return $changed;
    }
}
