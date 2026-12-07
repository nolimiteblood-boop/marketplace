<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryEvent extends Model
{
    protected $fillable = [
        'commande_id',
        'package_id',
        'stage',
        'actor_id',
        'actor_label',
        'details',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(DeliveryPackage::class, 'package_id');
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(DeliveryEventType::class, 'stage', 'code');
    }
}
