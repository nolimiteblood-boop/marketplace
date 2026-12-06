<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteContactSetting extends Model
{
    protected $fillable = [
        'id',
        'title',
        'instructions',
        'recipient_email',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'title' => 'Contactez LeGrandMarché',
                'instructions' => 'Une question ? Envoyez un message à notre équipe.',
            ]
        );
    }
}
