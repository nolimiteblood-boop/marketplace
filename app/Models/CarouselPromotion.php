<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarouselPromotion extends Model
{
    protected $fillable = [
        'text',
        'image_path',
        'destination_url',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'active' => 'boolean',
    ];
}
