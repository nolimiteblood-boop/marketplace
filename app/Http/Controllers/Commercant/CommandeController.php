<?php

namespace App\Http\Controllers\Commercant;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\DeliveryEvent;
use App\Models\DeliveryPackage;
use App\Notifications\DeliveryPackageReadyForPickup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                'lignes' => function ($query) use ($boutique) {
                    $query->where('boutique_id', $boutique->id)
                        ->with('produit');
                },
                'deliveryPackages' => function ($query) use ($boutique) {
                    $query->where('boutique_id', $boutique->id)
                        ->with('lignes.ligneCommande.produit');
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
                'lignes' => function ($query) use ($boutique) {
                    $query->where('boutique_id', $boutique->id)
                        ->with('produit');
                },
                'deliveryPackages' => function ($query) use ($boutique) {
                    $query->where('boutique_id', $boutique->id)
                        ->with('lignes.ligneCommande.produit');
                },
            ])
            ->firstOrFail();

        return view('commercant.commandes.show', compact('commande'));
    }

    public function updateStatut(Request $request, Commande $commande)
    {
        $boutique = $this->boutique();
        abort_unless(
            $commande->lignes()->where('boutique_id', $boutique->id)->exists(),
            403
        );

        throw ValidationException::withMessages([
            'statut' => 'Les commerçants ne modifient plus le statut global et ne marquent pas une commande comme expédiée. Utilise le suivi des colis de ta boutique.',
        ]);
    }

    public function updatePackageStatus(Request $request, DeliveryPackage $package)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['preparing', 'ready_for_pickup'])],
        ]);

        $boutique = $this->boutique();
        $package = DeliveryPackage::query()
            ->whereKey($package->id)
            ->where('boutique_id', $boutique->id)
            ->whereHas('commande', fn ($query) => $query->where('statut_paiement', 'paye'))
            ->firstOrFail();

        DB::transaction(function () use ($package, $data) {
            $lockedPackage = DeliveryPackage::whereKey($package->id)
                ->lockForUpdate()
                ->firstOrFail();

            $validTransition = ($lockedPackage->status === 'waiting' && $data['status'] === 'preparing')
                || ($lockedPackage->status === 'preparing' && $data['status'] === 'ready_for_pickup');

            if (!$validTransition) {
                throw ValidationException::withMessages([
                    'status' => 'Le colis ne peut pas passer à cette étape.',
                ]);
            }

            $lockedPackage->update([
                'status' => $data['status'],
                'ready_at' => $data['status'] === 'ready_for_pickup' ? now() : $lockedPackage->ready_at,
                'ready_by' => $data['status'] === 'ready_for_pickup' ? auth()->id() : $lockedPackage->ready_by,
            ]);

            DeliveryEvent::create([
                'commande_id' => $lockedPackage->commande_id,
                'package_id' => $lockedPackage->id,
                'stage' => $data['status'],
                'actor_id' => auth()->id(),
                'actor_label' => 'Commerçant',
                'occurred_at' => now(),
            ]);
        });

        $package->refresh()->load(['boutique', 'commande.utilisateur']);

        if ($package->status === 'ready_for_pickup') {
            \App\Models\User::where('role', 'admin')->get()->each(
                fn ($admin) => $admin->notify(new DeliveryPackageReadyForPickup($package))
            );
        }

        return redirect()
            ->route('commercant.commandes.show', $package->commande)
            ->with('success', 'Le statut du colis a été mis à jour.');
    }
}
