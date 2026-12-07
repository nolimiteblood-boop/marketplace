<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryRateSupplement extends Model
{
    protected $fillable = [
        'delivery_rate_id',
        'basis',
        'min_value',
        'max_value',
        'amount_eur',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'min_value' => 'integer',
            'max_value' => 'integer',
            'amount_eur' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function deliveryRate(): BelongsTo
    {
        return $this->belongsTo(DeliveryRate::class);
    }
}
