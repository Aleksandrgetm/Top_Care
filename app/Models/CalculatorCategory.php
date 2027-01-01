<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalculatorCategory extends Model
{
    protected $fillable = ['number', 'title', 'description', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CalculatorSection::class)->orderBy('sort_order')->orderBy('id');
    }
}
