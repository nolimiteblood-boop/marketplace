<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryRate extends Model
{
    protected $fillable = [
        'destination_id',
        'origin_code',
        'mode',
        'label',
        'commune',
        'min_weight_grams',
        'max_weight_grams',
        'min_quantity',
        'max_quantity',
        'base_fee',
        'fee_per_kg',
        'surcharge',
        'margin_percent',
        'zone_name',
        'communes',
        'minimum_days',
        'maximum_days',
        'cutoff_time',
        'service_days',
        'daily_capacity',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'min_weight_grams' => 'integer',
            'max_weight_grams' => 'integer',
            'min_quantity' => 'integer',
            'max_quantity' => 'integer',
            'base_fee' => 'decimal:2',
            'fee_per_kg' => 'decimal:2',
            'surcharge' => 'decimal:2',
            'margin_percent' => 'decimal:2',
            'communes' => 'array',
            'service_days' => 'array',
            'daily_capacity' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(DeliveryDestination::class, 'destination_id');
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class);
    }

    public function supplements(): HasMany
    {
        return $this->hasMany(DeliveryRateSupplement::class);
    }
}
