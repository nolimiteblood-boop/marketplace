<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategorieController extends Controller
{
    public function index()
    {
        $categories = Categorie::with(['parent', 'sousCategories'])
            ->withCount(['produits', 'boutiques', 'demandesCommercant'])
            ->orderByRaw('COALESCE(parent_id, id)')
            ->orderBy('parent_id')
            ->orderBy('nom')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $parents = Categorie::whereNull('parent_id')->orderBy('nom')->get();

        return view('admin.categories.create', compact('parents'));
    }

    public function store(Request $request)
    {
        $donnees = $request->validate([
            'nom' => 'required|string|max:255|unique:categories,nom',
            'description' => 'nullable|string',
            'active' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
        ]);

        if ($donnees['parent_id'] ?? null) {
            $parent = Categorie::findOrFail($donnees['parent_id']);
            if ($parent->parent_id !== null) {
                return back()->withErrors(['parent_id' => 'Une sous-catégorie ne peut pas avoir de sous-catégorie.'])->withInput();
            }
        }

        Categorie::create([
            ...$donnees,
            'slug' => Str::slug($donnees['nom']).'-'.Str::uuid(),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Catégorie ajoutée avec succès !');
    }

    public function edit(Categorie $categorie)
    {
        $parents = Categorie::whereNull('parent_id')
            ->where('id', '!=', $categorie->id)
            ->orderBy('nom')
            ->get();

        return view('admin.categories.edit', compact('categorie', 'parents'));
    }

    public function update(Request $request, Categorie $categorie)
    {
        $donnees = $request->validate([
            'nom' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'nom')->ignore($categorie->id),
            ],
            'description' => 'nullable|string',
            'active' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
        ]);

        if (($donnees['parent_id'] ?? null) == $categorie->id) {
            return back()->withErrors(['parent_id' => 'Une catégorie ne peut pas être son propre parent.'])->withInput();
        }

        if ($donnees['parent_id'] ?? null) {
            $parent = Categorie::findOrFail($donnees['parent_id']);
            if ($parent->parent_id !== null) {
                return back()->withErrors(['parent_id' => 'Une sous-catégorie ne peut pas avoir de sous-catégorie.'])->withInput();
            }
        }

        if ($categorie->sousCategories()->exists() && ($donnees['parent_id'] ?? null)) {
            return back()->withErrors(['parent_id' => 'Une catégorie ayant des sous-catégories doit rester une catégorie principale.'])->withInput();
        }

        $categorie->update([
            ...$donnees,
            'slug' => Str::slug($donnees['nom']).'-'.Str::uuid(),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Catégorie modifiée avec succès !');
    }

    public function destroy(Categorie $categorie)
    {
        if (
            $categorie->produits()->exists()
            || $categorie->sousCategories()->exists()
            || $categorie->boutiques()->exists()
            || $categorie->demandesCommercant()->exists()
        ) {
            return back()->with('error', 'Cette catégorie est utilisée et ne peut pas être supprimée.');
        }

        $categorie->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Catégorie supprimée avec succès !');
    }
}
