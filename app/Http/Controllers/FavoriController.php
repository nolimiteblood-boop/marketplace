<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriController extends Controller
{
    public function index(Request $request): View
    {
        $favoris = $request->user()
            ->favoris()
            ->with('boutique')
            ->orderByPivot('created_at', 'desc')
            ->paginate(12);

        return view('favoris.index', compact('favoris'));
    }

    public function store(Request $request, Produit $produit): RedirectResponse
    {
        abort_unless($produit->actif, 404);

        $request->user()->favoris()->syncWithoutDetaching([$produit->id]);

        return back()->with('success', 'Produit ajouté à tes favoris.');
    }

    public function destroy(Request $request, Produit $produit): RedirectResponse
    {
        $favoris = $request->user()->favoris();
        abort_unless(
            $favoris->where('produits.id', $produit->id)->exists(),
            404
        );

        $favoris->detach($produit->id);

        return back()->with('success', 'Produit retiré de tes favoris.');
    }
}
