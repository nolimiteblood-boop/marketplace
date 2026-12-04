<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Produit extends Model
{
    use HasFactory;

    protected $fillable = [
        'boutique_id',
        'categorie_id',
        'nom',
        'slug',
        'description',
        'prix',
        'stock',
        'image',
        'actif',
        'express_enabled',
        'preparation_delay',
        'preparation_hours',
        'weight_grams',
        'length_cm',
        'width_cm',
        'height_cm',
    ];

    protected $casts = [
        'prix' => 'decimal:2',
        'actif' => 'boolean',
        'express_enabled' => 'boolean',
        'preparation_hours' => 'integer',
        'weight_grams' => 'integer',
        'length_cm' => 'decimal:2',
        'width_cm' => 'decimal:2',
        'height_cm' => 'decimal:2',
    ];

    public function boutique(): BelongsTo
    {
        return $this->belongsTo(Boutique::class);
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }

    public function lignesCommande(): HasMany
    {
        return $this->hasMany(LigneCommande::class);
    }

    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class);
    }

    public function avisValides(): HasMany
    {
        return $this->hasMany(Avis::class)->where('valide', true);
    }

    public function favoris(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favoris', 'produit_id', 'user_id')
            ->withTimestamps();
    }
}
