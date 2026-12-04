<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BoutiqueController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'categorie' => ['nullable', Rule::in(config('marketplace.store_categories'))],
        ]);

        $categorie = $request->input('categorie');
        $boutiques = Boutique::with(['utilisateur', 'specialites'])
            ->withCount('produits')
            ->when($categorie, fn ($query) => $query->where('categorie_boutique', $categorie))
            ->orderBy('nom')
            ->paginate(20)
            ->withQueryString();
        $categoriesBoutique = config('marketplace.store_categories');

        return view('admin.boutiques.index', compact(
            'boutiques',
            'categoriesBoutique',
            'categorie'
        ));
    }
}
