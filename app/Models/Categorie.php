<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categorie extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'slug',
        'description',
        'active',
        'parent_id',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function produits(): HasMany
    {
        return $this->hasMany(Produit::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function sousCategories(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function boutiques(): BelongsToMany
    {
        return $this->belongsToMany(Boutique::class, 'boutique_specialites');
    }

    public function demandesCommercant(): BelongsToMany
    {
        return $this->belongsToMany(DemandeCommercant::class, 'demande_commercant_specialites');
    }

    public function scopeSelectable(Builder $query): Builder
    {
        return $query->where('active', true)
            ->where(function (Builder $query) {
                $query->whereNull('parent_id')
                    ->orWhereHas('parent', fn (Builder $parent) => $parent->where('active', true));
            });
    }
}
