<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryPackageLine extends Model
{
    protected $fillable = ['package_id', 'ligne_commande_id', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(DeliveryPackage::class, 'package_id');
    }

    public function ligneCommande(): BelongsTo
    {
        return $this->belongsTo(LigneCommande::class, 'ligne_commande_id');
    }
}
