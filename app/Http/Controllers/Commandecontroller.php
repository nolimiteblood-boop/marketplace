<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\LigneCommande;
use App\Models\AdresseLivraison;
use App\Models\Produit;
use App\Notifications\CommandeEnregistree;
use App\Notifications\NouvelleCommandeCommercant;
use App\Services\CommissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommandeController extends Controller
{
    /**
     * Afficher le formulaire de commande.
     */
    public function create()
    {
        $panier = session()->get('panier', []);

        if (empty($panier)) {
            return redirect()
                ->route('panier.index')
                ->with('error', 'Ton panier est vide.');
        }

        return view('commandes.create');
    }

    /**
     * Enregistrer une nouvelle commande.
     */
    public function store(
        Request $request,
        CommissionService $commissionService
    ) {
        $donnees = $request->validate([
            'nom_complet' => 'required|string|max:255',
            'telephone' => 'required|string|max:30',
            'adresse' => 'required|string|max:255',
            'code_postal' => 'required|string|max:20',
            'ville' => 'required|string|max:100',
            'pays' => 'required|string|max:100',
        ]);

        $panier = session()->get('panier', []);

        if (empty($panier)) {
            return redirect()
                ->route('panier.index')
                ->with('error', 'Ton panier est vide.');
        }

        $commande = DB::transaction(function () use (
            $request,
            $donnees,
            $panier,
            $commissionService
        ) {
            $total = 0;
            $produits = [];

            // Vérifier les produits et les stocks.
            foreach ($panier as $id => $article) {
                $produit = Produit::whereKey($id)
                    ->lockForUpdate()
                    ->first();

                if (!$produit) {
                    throw ValidationException::withMessages([
                        'panier' => 'Un produit de ton panier n’existe plus.',
                    ]);
                }

                $quantite = (int) ($article['quantite'] ?? 0);

                if (
                    $quantite < 1 ||
                    $produit->stock < $quantite ||
                    !$produit->actif
                ) {
                    throw ValidationException::withMessages([
                        'panier' => 'Le stock est insuffisant pour le produit : '
                            . $produit->nom,
                    ]);
                }

                $prix = (float) $produit->prix;

                $total += $prix * $quantite;

                $produits[] = [
                    'produit' => $produit,
                    'quantite' => $quantite,
                    'prix' => $prix,
                ];
            }

            // Créer la commande.
            $commande = Commande::create([
                'numero' => 'CMD-' . strtoupper(Str::random(10)),
                'user_id' => auth()->id(),
                'total' => round($total, 2),
                'statut' => 'en_attente',
                'statut_paiement' => 'en_attente',
                'commission_plateforme' => 0,
                'montant_commercants' => 0,
            ]);

            // Enregistrer l'adresse de livraison.
            AdresseLivraison::create([
                'commande_id' => $commande->id,
                'nom_complet' => $donnees['nom_complet'],
                'telephone' => $donnees['telephone'],
                'adresse' => $donnees['adresse'],
                'code_postal' => $donnees['code_postal'],
                'ville' => $donnees['ville'],
                'pays' => $donnees['pays'],
            ]);

            // Créer les lignes et réserver le stock.
            foreach ($produits as $article) {
                $produit = $article['produit'];

                LigneCommande::create([
                    'commande_id' => $commande->id,
                    'produit_id' => $produit->id,
                    'boutique_id' => $produit->boutique_id,
                    'quantite' => $article['quantite'],
                    'prix_unitaire' => $article['prix'],
                ]);

                $produit->decrement(
                    'stock',
                    $article['quantite']
                );
            }

            // Calculer les commissions de chaque boutique.
            $commissionService->enregistrerPaiementsBoutiques($commande);

            // Calculer les totaux de la plateforme et des commerçants.
            $commande->load('paiementsBoutiques');

            $commande->update([
                'commission_plateforme' =>
                    $commande->paiementsBoutiques->sum(
                        'commission_plateforme'
                    ),

                'montant_commercants' =>
                    $commande->paiementsBoutiques->sum(
                        'montant_net'
                    ),
            ]);

            return $commande;
        });

        // Notifier le client.
        $request->user()->notify(
            new CommandeEnregistree($commande)
        );

        // Notifier les commerçants concernés.
        $commande->load('lignes.boutique.utilisateur');

        $groupes = $commande->lignes->groupBy('boutique_id');

        foreach ($groupes as $lignes) {
            $boutique = $lignes->first()->boutique;

            if (!$boutique || !$boutique->utilisateur) {
                continue;
            }

            $montant = $lignes->sum(function ($ligne) {
                return $ligne->quantite * $ligne->prix_unitaire;
            });

            $boutique->utilisateur->notify(
                new NouvelleCommandeCommercant(
                    $commande,
                    $boutique,
                    (float) $montant
                )
            );
        }

        // Vider le panier.
        session()->forget('panier');

        return redirect()
            ->route('commandes.index')
            ->with(
                'success',
                'Ta commande a été enregistrée avec succès !'
            );
    }

    /**
     * Afficher les commandes du client connecté.
     */
    public function index()
    {
        $commandes = Commande::where('user_id', auth()->id())
            ->with(['lignes', 'adresseLivraison'])
            ->latest()
            ->paginate(10);

        return view('commandes.index', compact('commandes'));
    }

    /**
     * Afficher le détail d'une commande.
     */
    public function show(Commande $commande)
    {
        abort_unless(
            $commande->user_id === auth()->id(),
            403
        );

        $commande->load([
            'lignes.produit',
            'lignes.boutique',
            'adresseLivraison',
        ]);

        return view('commandes.show', compact('commande'));
    }
}
