<?php

namespace App\Console\Commands;

use App\Models\Commande;
use App\Services\StockCommandeService;
use Illuminate\Console\Command;

class ExpirerCommandesImpayees extends Command
{
    protected $signature = 'commandes:expirer-impayees';

    protected $description = 'Expire les commandes impayées et restitue leur stock';

    public function handle(StockCommandeService $stockService): int
    {
        $commandes = Commande::where('statut_paiement', 'en_attente')
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', now())
            ->where('stock_restitue', false)
            ->get();

        $nombre = 0;

        foreach ($commandes as $commande) {
            if ($stockService->restituerSiExpiree($commande)) {
                $nombre++;
            }
        }

        $this->info($nombre . ' commande(s) expirée(s).');

        return self::SUCCESS;
    }
}
