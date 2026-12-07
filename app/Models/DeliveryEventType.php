<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryEventType extends Model
{
    protected $fillable = [
        'code',
        'label',
        'active',
        'package_event',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'package_event' => 'boolean',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class, 'stage', 'code');
    }
}
