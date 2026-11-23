<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commande;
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
        ])
            ->latest()
            ->get();

        return view('admin.commandes.index', compact('commandes'));
    }

    // Afficher le détail d'une commande
    public function show(Commande $commande)
    {
        $commande->load([
            'utilisateur',
            'lignes',
            'adresseLivraison'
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

        $commande->update([
            'statut' => $request->statut,
        ]);

        return redirect()
            ->route('admin.commandes.show', $commande)
            ->with('success', 'Le statut de la commande a été modifié avec succès.');
    }
}
