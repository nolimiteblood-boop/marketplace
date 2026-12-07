<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->string('delivery_snapshot_destination_code', 3)->nullable();
            $table->string('delivery_snapshot_destination_name', 150)->nullable();
            $table->string('delivery_snapshot_commune', 100)->nullable();
            $table->string('delivery_snapshot_zone', 100)->nullable();
            $table->unsignedInteger('delivery_snapshot_item_quantity')->nullable();
            $table->unsignedInteger('delivery_snapshot_weight_grams')->nullable();
            $table->decimal('delivery_snapshot_base_fee_eur', 10, 2)->nullable();
            $table->decimal('delivery_snapshot_fixed_surcharge_eur', 10, 2)->nullable();
            $table->decimal('delivery_snapshot_weight_surcharge_eur', 10, 2)->nullable();
            $table->decimal('delivery_snapshot_quantity_surcharge_eur', 10, 2)->nullable();
            $table->decimal('delivery_snapshot_margin_percent', 6, 2)->nullable();
            $table->decimal('delivery_snapshot_final_fee', 10, 2)->nullable();
            $table->string('delivery_snapshot_currency', 3)->nullable();
        });

        Schema::create('delivery_rate_supplements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_rate_id')
                ->constrained('delivery_rates')
                ->cascadeOnDelete();
            $table->string('basis', 12);
            $table->unsignedInteger('min_value');
            $table->unsignedInteger('max_value');
            $table->decimal('amount_eur', 10, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['delivery_rate_id', 'basis', 'active']);
        });
    }

    public function down(): void
    {
        throw new \LogicException(
            'Cette migration ajoute des tarifs et des instantanés de commande persistants. '
            .'Utilisez une migration corrective pour préserver ces données.'
        );
    }
};
