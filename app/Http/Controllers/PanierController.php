<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Http\Request;

class PanierController extends Controller
{
    // Afficher le panier
    public function index()
    {
        $panier = session()->get('panier', []);

        $total = 0;

        foreach ($panier as $article) {
            $total += $article['prix'] * $article['quantite'];
        }

        return view('panier.index', compact('panier', 'total'));
    }

    // Ajouter un produit au panier
    public function ajouter(Request $request, Produit $produit)
    {
        $quantiteDemandee = $request->validate([
            'quantite' => ['nullable', 'integer', 'min:1', 'max:99'],
        ])['quantite'] ?? 1;

        if (! $produit->actif || $produit->stock < 1) {
            return back()->with('erreur', 'Ce produit n’est pas disponible.');
        }

        $panier = session()->get('panier', []);

        $id = $produit->id;

        if (isset($panier[$id])) {
            if ($panier[$id]['quantite'] + $quantiteDemandee > $produit->stock) {
                return back()->with('erreur', 'Stock insuffisant.');
            }

            $panier[$id]['quantite'] += $quantiteDemandee;
        } else {
            $panier[$id] = [
                'id' => $produit->id,
                'nom' => $produit->nom,
                'prix' => (float) $produit->prix,
                'quantite' => $quantiteDemandee,
                'image' => $produit->image,
                'stock' => $produit->stock,
            ];
        }

        session()->put('panier', $panier);

        return back()->with('success', 'Produit ajouté au panier !');
    }

    // Acheter directement un produit
    public function acheterDirect(Request $request, Produit $produit)
    {
        $quantite = $request->validate([
            'quantite' => ['required', 'integer', 'min:1', 'max:99'],
        ])['quantite'];

        $produit->refresh();

        if (! $produit->actif || $quantite > $produit->stock) {
            return back()->with('erreur', 'Ce produit n’est pas disponible.');
        }

        session()->put('checkout_source', 'direct');
        session()->put('achat_direct_items', [
            $produit->id => [
                'id' => $produit->id,
                'nom' => $produit->nom,
                'prix' => (float) $produit->prix,
                'quantite' => $quantite,
                'image' => $produit->image,
                'stock' => $produit->stock,
            ],
        ]);

        session()->forget('delivery_quote');

        return redirect()->route('commandes.create', ['source' => 'direct']);
    }

    // Modifier la quantité
    public function modifier(Request $request, $id)
    {
        $donnees = $request->validate([
            'quantite' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $panier = session()->get('panier', []);

        if (! isset($panier[$id])) {
            return back();
        }

        $produit = Produit::findOrFail($id);

        if ($donnees['quantite'] > $produit->stock || ! $produit->actif) {
            return back()->with('erreur', 'Stock insuffisant.');
        }

        $panier[$id]['quantite'] = $donnees['quantite'];

        session()->put('panier', $panier);

        return back()->with('success', 'Quantité modifiée.');
    }

    // Supprimer un produit du panier
    public function supprimer($id)
    {
        $panier = session()->get('panier', []);

        unset($panier[$id]);

        session()->put('panier', $panier);

        return back()->with('success', 'Produit retiré du panier.');
    }
}
