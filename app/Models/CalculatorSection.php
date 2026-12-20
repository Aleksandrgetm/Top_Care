<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalculatorSection extends Model
{
    protected $fillable = ['calculator_category_id', 'code', 'title', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CalculatorCategory::class, 'calculator_category_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CalculatorItem::class)->orderBy('sort_order')->orderBy('id');
    }
}
