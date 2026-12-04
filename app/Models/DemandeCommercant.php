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
