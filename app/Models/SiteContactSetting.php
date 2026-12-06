<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteContactSetting extends Model
{
    protected $fillable = [
        'id',
        'company_name',
        'title',
        'instructions',
        'recipient_email',
        'phone',
        'postal_address',
        'availability_hours',
        'social_links',
        'show_email',
        'show_phone',
        'show_address',
        'show_hours',
        'show_social_links',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'show_email' => 'boolean',
            'show_phone' => 'boolean',
            'show_address' => 'boolean',
            'show_hours' => 'boolean',
            'show_social_links' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'company_name' => 'LeGrandMarché',
                'title' => 'Contactez LeGrandMarché',
                'instructions' => 'Une question ? Envoyez un message à notre équipe.',
            ]
        );
    }
}
