<?php

namespace App\Http\Controllers;

use App\Models\DemandeCommercant;
use App\Models\User;
use App\Notifications\NouvelleDemandeCommercant;
use Illuminate\Http\Request;

class DemandeCommercantController extends Controller
{
    // Afficher le formulaire de demande
    public function create(Request $request)
    {
        $demande = DemandeCommercant::where(
            'user_id',
            $request->user()->id
        )->first();

        return view('commercant.demande', compact('demande'));
    }

    // Enregistrer la demande
    public function store(Request $request)
    {
        $user = $request->user();

        // Vérifier si une demande existe déjà
        $existe = DemandeCommercant::where(
            'user_id',
            $user->id
        )->exists();

        if ($existe) {
            return redirect()->route('commercant.demande')
                ->with('error', 'Tu as déjà envoyé une demande.');
        }

        // Vérifier les informations du formulaire
        $donnees = $request->validate([
            'nom_boutique' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'telephone' => 'nullable|string|max:30',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            $donnees['logo'] = $request->file('logo')->store('boutiques/logos', 'public');
        }

        $donnees['user_id'] = $user->id;
        $donnees['statut'] = 'en_attente';

        // Enregistrer la demande
        $demande = DemandeCommercant::create($donnees);

        // Prévenir tous les administrateurs
        $administrateurs = User::where('role', 'admin')->get();

        foreach ($administrateurs as $administrateur) {
            $administrateur->notify(
                new NouvelleDemandeCommercant($demande)
            );
        }

        return redirect()->route('commercant.demande')
            ->with('success', 'Ta demande a bien été envoyée !');
    }
}
