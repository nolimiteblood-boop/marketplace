<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_destinations', function (Blueprint $table) {
            $table->decimal('normal_free_threshold_eur', 10, 2)->default(150);
            $table->decimal('express_free_threshold_eur', 10, 2)->nullable();
        });

        $existingThreshold = DB::table('delivery_settings')
            ->where('key', 'free_threshold_eur')
            ->value('value');
        $normalThreshold = is_numeric($existingThreshold)
            ? number_format((float) $existingThreshold, 2, '.', '')
            : '150.00';

        DB::table('delivery_destinations')->update([
            'normal_free_threshold_eur' => $normalThreshold,
        ]);

        Schema::table('delivery_rates', function (Blueprint $table) {
            $table->unsignedInteger('min_quantity')->default(1);
            $table->unsignedInteger('max_quantity')->default(1000000);
            $table->decimal('surcharge', 10, 2)->default(0);
            $table->string('zone_name')->nullable();
            $table->json('communes')->nullable();
        });

        Schema::create('delivery_event_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('label', 120);
            $table->boolean('active')->default(true);
            $table->boolean('package_event')->default(true);
            $table->timestamps();
        });

        $eventTypes = [
            ['preparation_pending', 'Commande reçue', true],
            ['preparing', 'En préparation', true],
            ['ready_for_pickup', 'Prêt pour la collecte', true],
            ['picked_up', 'Récupéré par la Marketplace', true],
            ['packed', 'Colis préparé', true],
            ['tracking_updated', 'Suivi mis à jour', true],
            ['handed_to_carrier', 'Remis au transporteur', true],
            ['in_transit', 'En transit', true],
            ['delivered', 'Livré', true],
            ['incident', 'Incident', true],
            ['returned', 'Retourné', true],
            ['package_split', 'Colis divisé', true],
            ['order_received', 'Commande reçue', false],
            ['payment_confirmed', 'Paiement confirmé', false],
            ['delivery_quote_recalculated', 'Tarif de livraison recalculé', false],
        ];

        foreach ($eventTypes as [$code, $label, $packageEvent]) {
            DB::table('delivery_event_types')->insert([
                'code' => $code,
                'label' => $label,
                'active' => true,
                'package_event' => $packageEvent,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        throw new \LogicException(
            'Cette migration ajoute une configuration et un catalogue d’événements persistants. '
            .'Utilisez une migration corrective pour préserver les données de livraison.'
        );
    }
};
