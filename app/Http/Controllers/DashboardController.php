<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Conversation;
use App\Models\LigneCommande;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();
        $commandesRecentes = $user->commandes()
            ->with('lignes.produit')
            ->latest()
            ->take(5)
            ->get();
        $favorisRecents = $user->favoris()
            ->with('boutique')
            ->orderByPivot('created_at', 'desc')
            ->take(4)
            ->get();
        $notifications = $user->notifications()->latest()->take(5)->get();
        $unreadCount = $user->unreadNotifications()->count();

        $donneesCommercant = null;
        if ($user->role === 'commercant') {
            $boutique = $user->boutique()->first();

            if ($boutique) {
                $commandesBoutique = Commande::query()
                    ->where('statut_paiement', 'paye')
                    ->whereHas('lignes', fn ($query) => $query
                        ->where('boutique_id', $boutique->id));

                $revenu = LigneCommande::query()
                    ->join('commandes', 'commandes.id', '=', 'ligne_commandes.commande_id')
                    ->where('ligne_commandes.boutique_id', $boutique->id)
                    ->where('commandes.statut_paiement', 'paye')
                    ->sum(DB::raw('ligne_commandes.quantite * ligne_commandes.prix_unitaire'));

                $ventesParJour = LigneCommande::query()
                    ->join('commandes', 'commandes.id', '=', 'ligne_commandes.commande_id')
                    ->where('ligne_commandes.boutique_id', $boutique->id)
                    ->where('commandes.statut_paiement', 'paye')
                    ->where('commandes.created_at', '>=', now()->subDays(6)->startOfDay())
                    ->selectRaw('DATE(commandes.created_at) as jour, SUM(ligne_commandes.quantite * ligne_commandes.prix_unitaire) as total')
                    ->groupByRaw('DATE(commandes.created_at)')
                    ->orderBy('jour')
                    ->get();

                $conversations = Conversation::query()
                    ->where('boutique_id', $boutique->id)
                    ->with(['client', 'lastMessage'])
                    ->withCount([
                        'messages as unread_count' => fn ($query) => $query
                            ->whereNull('read_at')
                            ->where('sender_id', '!=', $user->id),
                    ])
                    ->latest('updated_at')
                    ->take(5)
                    ->get();

                $donneesCommercant = [
                    'boutique' => $boutique,
                    'revenu' => $revenu,
                    'commandesCount' => (clone $commandesBoutique)->count(),
                    'produitsCount' => $boutique->produits()->count(),
                    'stockTotal' => $boutique->produits()->sum('stock'),
                    'produits' => $boutique->produits()
                        ->orderBy('nom')
                        ->take(5)
                        ->get(),
                    'commandesRecentes' => (clone $commandesBoutique)
                        ->with(['utilisateur', 'lignes' => fn ($query) => $query
                            ->where('boutique_id', $boutique->id)])
                        ->latest()
                        ->take(5)
                        ->get(),
                    'ventesParJour' => $ventesParJour,
                    'conversations' => $conversations,
                ];
            }
        }

        return view('dashboard', compact(
            'commandesRecentes',
            'favorisRecents',
            'notifications',
            'unreadCount',
            'donneesCommercant'
        ));
    }
}
