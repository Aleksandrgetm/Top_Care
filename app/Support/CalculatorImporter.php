<?php

namespace App\Support;

use App\Models\CalculatorCategory;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Imports a price list JSON (categories → sections → items) into the calculator tables. */
class CalculatorImporter
{
    public static function importFile(string $path): int
    {
        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data['categories'] ?? null)) {
            throw new RuntimeException("Invalid price list file: {$path}");
        }

        return self::import($data['categories']);
    }

    /** @return int number of items imported */
    public static function import(array $categories): int
    {
        $count = 0;

        DB::transaction(function () use ($categories, &$count) {
            foreach (array_values($categories) as $ci => $cat) {
                $category = CalculatorCategory::create([
                    'number' => $cat['number'] ?? null,
                    'title' => $cat['title'],
                    'description' => $cat['description'] ?? null,
                    'sort_order' => ($ci + 1) * 10,
                ]);

                foreach (array_values($cat['sections'] ?? []) as $si => $sec) {
                    $section = $category->sections()->create([
                        'code' => $sec['code'] ?? null,
                        'title' => $sec['title'] ?? null,
                        'sort_order' => ($si + 1) * 10,
                    ]);

                    foreach (array_values($sec['items'] ?? []) as $ii => $item) {
                        $section->items()->create([
                            'code' => $item['code'] ?? null,
                            'title' => $item['title'],
                            'unit' => $item['unit'] ?? '',
                            'materials' => $item['materials'] ?? null,
                            'price_type' => $item['price_type'] ?? 'fixed',
                            'price' => $item['price'] ?? null,
                            'price_note' => $item['price_note'] ?? null,
                            'sort_order' => ($ii + 1) * 10,
                        ]);
                        $count++;
                    }
                }
            }
        });

        return $count;
    }
}
