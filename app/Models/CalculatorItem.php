<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculatorItem extends Model
{
    public const PRICE_TYPES = [
        'fixed' => 'Price',
        'from' => 'From (no …)',
        'included' => 'Included',
        'on_request' => 'Text only',
    ];

    /** ar = with materials, bez = labour only. */
    public const MATERIALS = [
        'bez' => 'bez',
        'ar' => 'ar',
        '' => '—',
    ];

    protected $fillable = [
        'calculator_section_id', 'code', 'title', 'unit', 'materials',
        'price_type', 'price', 'price_note', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(CalculatorSection::class, 'calculator_section_id');
    }

    /** Items with a number take part in the total. */
    public function isPriced(): bool
    {
        return in_array($this->price_type, ['fixed', 'from'], true) && $this->price !== null;
    }
}
