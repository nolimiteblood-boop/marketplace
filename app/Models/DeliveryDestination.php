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
        'normal_free_threshold_eur',
        'express_free_threshold_eur',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'carrier_names' => 'array',
            'normal_free_threshold_eur' => 'decimal:2',
            'express_free_threshold_eur' => 'decimal:2',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(DeliveryRate::class, 'destination_id');
    }
}
