<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Notifications\StatutCommandeModifie;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommandeController extends Controller
{
    // Afficher toutes les commandes
    public function index()
    {
        $commandes = Commande::with([
            'utilisateur',
            'lignes',
            'adresseLivraison'
        ])->latest()->get();

        return view('admin.commandes.index', compact('commandes'));
    }

    // Afficher le détail d'une commande
    public function show(Commande $commande)
    {
        $commande->load([
            'utilisateur',
            'lignes',
            'adresseLivraison',
            'paiementsBoutiques',
        ]);

        return view('admin.commandes.show', compact('commande'));
    }

    // Modifier le statut d'une commande
    public function updateStatut(Request $request, Commande $commande)
    {
        $request->validate([
            'statut' => [
                'required',
                Rule::in([
                    'en_attente',
                    'confirmee',
                    'en_preparation',
                    'expediee',
                    'livree',
                    'annulee',
                ]),
            ],
        ]);

        // Vérifier si le statut change réellement
        $ancienStatut = $commande->statut;
        $nouveauStatut = $request->statut;

        $commande->update([
            'statut' => $nouveauStatut,
            'preparation_started_at' => $nouveauStatut === 'en_preparation'
                ? ($commande->preparation_started_at ?? now())
                : $commande->preparation_started_at,
            'shipped_at' => $nouveauStatut === 'expediee'
                ? ($commande->shipped_at ?? now())
                : $commande->shipped_at,
        ]);

        // Notifier le client uniquement si le statut a changé
        if ($ancienStatut !== $nouveauStatut) {
            $commande->utilisateur->notify(
                new StatutCommandeModifie($commande)
            );
        }

        return redirect()
            ->route('admin.commandes.show', $commande)
            ->with('success', 'Le statut de la commande a été modifié avec succès.');
    }
}
