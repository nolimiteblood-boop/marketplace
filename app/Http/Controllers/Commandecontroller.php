<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\LigneCommande;
use App\Models\AdresseLivraison;
use App\Models\Produit;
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
     * Enregistrer la commande et réserver le stock.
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
            $donnees,
            $panier,
            $commissionService
        ) {
            $totalCentimes = 0;
            $produits = [];

            // Vérifier les produits et préparer les montants.
            foreach ($panier as $id => $article) {
                $produit = Produit::whereKey($id)->first();

                if (!$produit || !$produit->actif) {
                    throw ValidationException::withMessages([
                        'panier' => 'Un produit de ton panier n’est plus disponible.',
                    ]);
                }

                $quantite = (int) ($article['quantite'] ?? 0);

                if ($quantite < 1) {
                    throw ValidationException::withMessages([
                        'panier' => 'Une quantité de produit est invalide.',
                    ]);
                }

                if (!$produit->boutique_id) {
                    throw ValidationException::withMessages([
                        'panier' => 'Un produit ne possède pas de boutique valide.',
                    ]);
                }

                $prixCentimes = (int) round(
                    (float) $produit->prix * 100
                );

                if ($prixCentimes <= 0) {
                    throw ValidationException::withMessages([
                        'panier' => 'Un produit possède un prix invalide.',
                    ]);
                }

                $totalCentimes += $prixCentimes * $quantite;

                $produits[] = [
                    'produit' => $produit,
                    'quantite' => $quantite,
                    'prix' => $prixCentimes / 100,
                ];
            }

            if ($totalCentimes <= 0) {
                throw ValidationException::withMessages([
                    'panier' => 'Le montant de la commande est invalide.',
                ]);
            }

            // Créer la commande.
            $commande = Commande::create([
                'numero' => 'CMD-' . strtoupper(Str::random(10)),
                'user_id' => auth()->id(),
                'total' => $totalCentimes / 100,
                'statut' => 'en_attente',
                'statut_paiement' => 'en_attente',
                'commission_plateforme' => 0,
                'montant_commercants' => 0,
                'payment_expires_at' => now()->addMinutes(60),
                'stock_restitue' => false,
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

                $stockModifie = Produit::whereKey($produit->id)
                    ->where('actif', true)
                    ->where('stock', '>=', $article['quantite'])
                    ->decrement('stock', $article['quantite']);

                if ($stockModifie === 0) {
                    throw ValidationException::withMessages([
                        'panier' => 'Le stock est insuffisant pour le produit : '
                            . $produit->nom,
                    ]);
                }

                LigneCommande::create([
                    'commande_id' => $commande->id,
                    'produit_id' => $produit->id,
                    'boutique_id' => $produit->boutique_id,
                    'quantite' => $article['quantite'],
                    'prix_unitaire' => $article['prix'],
                ]);
            }

            // Calculer les commissions par boutique.
            $commissionService->enregistrerPaiementsBoutiques(
                $commande
            );

            // Mettre à jour les montants de la commande.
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

        /*
         * Après un achat direct :
         * restaurer le panier qui existait avant l'achat.
         */
        if (session()->get('achat_direct', false)) {
            $ancienPanier = session()->get(
                'panier_avant_achat_direct',
                []
            );

            session()->put('panier', $ancienPanier);

            session()->forget([
                'achat_direct',
                'panier_avant_achat_direct',
            ]);
        } else {
            // Achat classique : vider le panier.
            session()->forget('panier');
        }

        // Rediriger vers le paiement.
        return redirect()
            ->route('paiements.create', $commande)
            ->with(
                'success',
                'Ta commande est enregistrée. Tu peux maintenant procéder au paiement.'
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
            (int) $commande->user_id === (int) auth()->id(),
            403
        );

        $commande->load([
            'lignes.produit',
            'lignes.boutique',
            'adresseLivraison',
            'paiementsBoutiques',
        ]);

        return view('commandes.show', compact('commande'));
    }
}
