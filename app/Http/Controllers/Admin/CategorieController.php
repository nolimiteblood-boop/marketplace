<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategorieController extends Controller
{
    // Afficher toutes les catégories
    public function index()
    {
        $categories = Categorie::withCount('produits')
            ->orderBy('nom')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    // Afficher le formulaire de création
    public function create()
    {
        return view('admin.categories.create');
    }

    // Enregistrer une nouvelle catégorie
    public function store(Request $request)
    {
        $request->validate([
            'nom' => 'required|string|max:255|unique:categories,nom',
            'description' => 'nullable|string',
            'active' => 'required|boolean',
        ]);

        Categorie::create([
            'nom' => $request->nom,
            'slug' => Str::slug($request->nom) . '-' . Str::uuid(),
            'description' => $request->description,
            'active' => $request->active,
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Catégorie ajoutée avec succès !');
    }

    // Afficher le formulaire de modification
    public function edit(Categorie $categorie)
    {
        return view('admin.categories.edit', compact('categorie'));
    }

    // Enregistrer les modifications
    public function update(Request $request, Categorie $categorie)
    {
        $request->validate([
            'nom' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'nom')->ignore($categorie->id),
            ],
            'description' => 'nullable|string',
            'active' => 'required|boolean',
        ]);

        $categorie->update([
            'nom' => $request->nom,
            'slug' => Str::slug($request->nom) . '-' . Str::uuid(),
            'description' => $request->description,
            'active' => $request->active,
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Catégorie modifiée avec succès !');
    }

    // Supprimer une catégorie
    public function destroy(Categorie $categorie)
    {
        $categorie->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Catégorie supprimée avec succès !');
    }
}
