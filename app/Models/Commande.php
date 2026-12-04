<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Commande extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero',
        'user_id',
        'total',
        'statut',
        'statut_paiement',
        'commission_plateforme',
        'montant_commercants',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'payment_expires_at',
        'stock_restitue',
        'livraison_confirmee',
        'livraison_confirmee_par',
        'livraison_confirmee_le',
        'paid_at',
        'preparation_started_at',
        'shipped_at',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'commission_plateforme' => 'decimal:2',
        'montant_commercants' => 'decimal:2',
        'payment_expires_at' => 'datetime',
        'stock_restitue' => 'boolean',
        'livraison_confirmee' => 'boolean',
        'livraison_confirmee_le' => 'datetime',
        'paid_at' => 'datetime',
        'preparation_started_at' => 'datetime',
        'shipped_at' => 'datetime',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneCommande::class);
    }

    public function adresseLivraison(): HasOne
    {
        return $this->hasOne(AdresseLivraison::class);
    }


    public function paiementsBoutiques(): HasMany
    {
        return $this->hasMany(PaiementBoutique::class);
    }
}
