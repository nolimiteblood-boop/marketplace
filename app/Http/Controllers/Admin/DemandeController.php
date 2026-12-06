<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\DemandeCommercant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DemandeController extends Controller
{
    public function index()
    {
        $demandes = DemandeCommercant::with(['utilisateur', 'specialites'])
            ->latest()
            ->get();

        $typesBoutique = config('marketplace.store_types');
        $categoriesBoutique = config('marketplace.store_categories');
        $specialites = Categorie::whereNull('parent_id')
            ->where('active', true)
            ->with(['sousCategories' => function ($query) {
                $query->where('active', true)->orderBy('nom');
            }])
            ->orderBy('nom')
            ->get();

        return view('admin.demandes', compact(
            'demandes',
            'typesBoutique',
            'categoriesBoutique',
            'specialites'
        ));
    }

    public function accepter(Request $request, DemandeCommercant $demande)
    {
        if ($demande->statut !== 'en_attente') {
            return back()->with('error', 'Cette demande a déjà été traitée.');
        }

        $classification = $request->validate([
            'type_boutique' => ['required', Rule::in(array_keys(config('marketplace.store_types')))],
            'categorie_boutique' => ['required', Rule::in(config('marketplace.store_categories'))],
            'specialites' => ['required', 'array', 'min:1'],
            'specialites.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('categories', 'id')->where('active', true),
            ],
        ]);
        $this->validerSpecialites($classification['specialites']);

        DB::transaction(function () use ($demande, $classification) {

            $user = $demande->utilisateur;
            $demande->update([
                'type_boutique' => $classification['type_boutique'],
                'categorie_boutique' => $classification['categorie_boutique'],
            ]);
            $demande->specialites()->sync($classification['specialites']);

            $boutique = Boutique::create([
                'user_id' => $user->id,
                'nom' => $demande->nom_boutique,
                'slug' => Str::slug($demande->nom_boutique)
                    .'-'.$user->id,
                'description' => $demande->description,
                'telephone' => $demande->telephone,
                'address_line_1' => $demande->address_line_1,
                'address_line_2' => $demande->address_line_2,
                'address_postal_code' => $demande->address_postal_code,
                'address_city' => $demande->address_city,
                'address_country' => $demande->address_country,
                'logo' => $demande->logo,
                'statut' => 'active',
                'type_boutique' => $classification['type_boutique'],
                'categorie_boutique' => $classification['categorie_boutique'],
            ]);
            $boutique->specialites()->sync($classification['specialites']);

            $user->update([
                'role' => 'commercant',
            ]);

            $demande->update([
                'statut' => 'acceptee',
            ]);
        });

        return back()->with('success', 'Commerçant accepté et boutique créée !');
    }

    private function validerSpecialites(array $ids): void
    {
        $count = Categorie::selectable()->whereIn('id', $ids)->count();

        if ($count !== count(array_unique(array_map('intval', $ids)))) {
            throw ValidationException::withMessages([
                'specialites' => 'Choisis uniquement des catégories ou sous-catégories actives.',
            ]);
        }
    }

    public function refuser(DemandeCommercant $demande)
    {
        if ($demande->statut !== 'en_attente') {
            return back()->with('error', 'Cette demande a déjà été traitée.');
        }

        $demande->update([
            'statut' => 'refusee',
        ]);

        return back()->with('success', 'Demande refusée.');
    }
}
