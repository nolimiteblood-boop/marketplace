<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryDestination extends Model
{
    protected $fillable = [
        'code',
        'name',
        'region',
        'classification',
        'active',
        'carrier_names',
        'customs_notes',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'carrier_names' => 'array',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(DeliveryRate::class, 'destination_id');
    }
}
