<?php

namespace App\Http\Controllers\Commercant;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use App\Models\Commande;

class CommandeController extends Controller
{
    // Récupérer la boutique du commerçant connecté.
    private function boutique()
    {
        return Boutique::where('user_id', auth()->id())->firstOrFail();
    }

    // Afficher uniquement les commandes payées de sa boutique.
    public function index()
    {
        $boutique = $this->boutique();

        $commandes = Commande::where('statut_paiement', 'paye')
            ->whereHas('lignes', function ($query) use ($boutique) {
                $query->where('boutique_id', $boutique->id);
            })
            ->with([
                'utilisateur',
                'adresseLivraison',
                'lignes' => function ($query) use ($boutique) {
                    $query->where('boutique_id', $boutique->id)
                        ->with('produit');
                },
            ])
            ->latest()
            ->get();

        return view('commercant.commandes.index', compact('commandes'));
    }

    // Afficher uniquement le détail des commandes payées de sa boutique.
    public function show(Commande $commande)
    {
        $boutique = $this->boutique();

        $commande = Commande::whereKey($commande->id)
            ->where('statut_paiement', 'paye')
            ->whereHas('lignes', function ($query) use ($boutique) {
                $query->where('boutique_id', $boutique->id);
            })
            ->with([
                'utilisateur',
                'adresseLivraison',
                'lignes' => function ($query) use ($boutique) {
                    $query->where('boutique_id', $boutique->id)
                        ->with('produit');
                },
            ])
            ->firstOrFail();

        return view('commercant.commandes.show', compact('commande'));
    }
}
