<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Avis;

class AvisController extends Controller
{
    // Afficher tous les avis
    public function index()
    {
        $avis = Avis::with(['produit', 'utilisateur'])
            ->latest()
            ->get();

        return view('admin.avis.index', compact('avis'));
    }

    // Valider ou masquer un avis
    public function update(Avis $avi)
    {
        $avi->update([
            'valide' => !$avi->valide,
        ]);

        return back()->with('success', 'Le statut de l’avis a été modifié.');
    }

    // Supprimer un avis
    public function destroy(Avis $avi)
    {
        $avi->delete();

        return back()->with('success', 'L’avis a été supprimé.');
    }
}
