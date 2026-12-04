<?php

namespace App\Http\Controllers\Commercant;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use App\Models\Commande;
use App\Notifications\StatutCommandeModifie;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

    public function updateStatut(Request $request, Commande $commande)
    {
        $data = $request->validate([
            'statut' => ['required', Rule::in(['en_preparation', 'expediee'])],
        ]);

        $boutique = $this->boutique();
        $commande = Commande::whereKey($commande->id)
            ->where('statut_paiement', 'paye')
            ->whereHas('lignes', fn ($query) => $query
                ->where('boutique_id', $boutique->id))
            ->firstOrFail();

        if ($data['statut'] === 'en_preparation'
            && !in_array($commande->statut, ['en_attente', 'confirmee'], true)) {
            throw ValidationException::withMessages([
                'statut' => 'Cette commande ne peut plus passer en préparation.',
            ]);
        }

        if ($data['statut'] === 'expediee' && $commande->statut !== 'en_preparation') {
            throw ValidationException::withMessages([
                'statut' => 'La commande doit être en préparation avant son expédition.',
            ]);
        }

        if ($commande->statut !== $data['statut']) {
            $commande->update([
                'statut' => $data['statut'],
                'preparation_started_at' => $data['statut'] === 'en_preparation'
                    ? ($commande->preparation_started_at ?? now())
                    : $commande->preparation_started_at,
                'shipped_at' => $data['statut'] === 'expediee'
                    ? now()
                    : $commande->shipped_at,
            ]);

            $commande->utilisateur?->notify(new StatutCommandeModifie($commande));
        }

        return redirect()
            ->route('commercant.commandes.show', $commande)
            ->with('success', 'Le statut de la commande a été mis à jour.');
    }
}
