<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DemandeCommercant extends Model
{
    protected $fillable = [
        'user_id',
        'nom_boutique',
        'description',
        'telephone',
        'address_line_1',
        'address_line_2',
        'address_postal_code',
        'address_city',
        'address_country',
        'logo',
        'statut',
        'type_boutique',
        'categorie_boutique',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function specialites(): BelongsToMany
    {
        return $this->belongsToMany(Categorie::class, 'demande_commercant_specialites');
    }
}
