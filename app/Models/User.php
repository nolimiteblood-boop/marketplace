<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // COMMANDES DU CLIENT
    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class);
    }

    // BOUTIQUE DU COMMERÇANT
    public function boutique(): HasOne
    {
        return $this->hasOne(Boutique::class);
    }

    // AVIS LAISSÉS PAR LE CLIENT
    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class);
    }
}
