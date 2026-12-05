<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryPackage extends Model
{
    protected $fillable = [
        'commande_id',
        'boutique_id',
        'status',
        'weight_grams',
        'length_cm',
        'width_cm',
        'height_cm',
        'carrier_name',
        'tracking_number',
        'tracking_url',
        'ready_at',
        'ready_by',
        'picked_up_at',
        'picked_up_by',
    ];

    protected function casts(): array
    {
        return [
            'weight_grams' => 'integer',
            'length_cm' => 'decimal:2',
            'width_cm' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
        ];
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function boutique(): BelongsTo
    {
        return $this->belongsTo(Boutique::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(DeliveryPackageLine::class, 'package_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class, 'package_id');
    }
}
