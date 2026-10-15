<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'company_name',
        'vat_number',
        'contact_name',
        'email',
        'phone',
        'billing_street',
        'billing_number',
        'billing_postal_code',
        'billing_city',
        'billing_country',
        'delivery_street',
        'delivery_number',
        'delivery_postal_code',
        'delivery_city',
        'delivery_country',
        'delivery_instructions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
