<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrateType extends Model
{
    protected $fillable = [
        'name',
        'deposit_cents',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'deposit_cents' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
