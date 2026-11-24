<?php

namespace App\Http\Controllers;

use App\Models\Avis;
use App\Models\Produit;
use Illuminate\Http\Request;

class AvisController extends Controller
{
    public function store(Request $request, Produit $produit)
    {
        // Vérifier que le produit est disponible
        abort_unless($produit->actif, 404);

        // Vérifier que le client a acheté ce produit
        $achat = $request->user()
            ->commandes()
            ->whereHas('lignes', function ($query) use ($produit) {
                $query->where('produit_id', $produit->id);
            })
            ->where('statut_paiement', 'paye')
            ->exists();

        if (!$achat) {
            return back()->with('error', 'Tu dois avoir acheté ce produit avant de laisser un avis.');
        }

        // Vérifier que le client n'a pas déjà laissé un avis
        $dejaAvis = Avis::where('produit_id', $produit->id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if ($dejaAvis) {
            return back()->with('error', 'Tu as déjà laissé un avis sur ce produit.');
        }

        // Valider les informations
        $donnees = $request->validate([
            'note' => 'required|integer|min:1|max:5',
            'commentaire' => 'nullable|string|max:2000',
        ]);

        // Enregistrer l'avis
        Avis::create([
            'produit_id' => $produit->id,
            'user_id' => $request->user()->id,
            'note' => $donnees['note'],
            'commentaire' => $donnees['commentaire'] ?? null,
            'valide' => true,
        ]);

        return back()->with('success', 'Merci pour ton avis !');
    }
}
