<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produits', function (Blueprint $table) {
            $table->boolean('express_enabled')->default(false);
            $table->string('preparation_delay')->default('24h');
            $table->unsignedSmallInteger('preparation_hours')->nullable();
            $table->unsignedInteger('weight_grams')->nullable();
            $table->decimal('length_cm', 8, 2)->nullable();
            $table->decimal('width_cm', 8, 2)->nullable();
            $table->decimal('height_cm', 8, 2)->nullable();
        });

        Schema::create('delivery_destinations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->string('name');
            $table->string('region');
            $table->string('classification')->nullable();
            $table->boolean('active')->default(false);
            $table->json('carrier_names')->nullable();
            $table->text('customs_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('delivery_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')
                ->constrained('delivery_destinations')
                ->cascadeOnDelete();
            $table->string('origin_code', 8)->default('MQ');
            $table->string('mode', 16);
            $table->string('label');
            $table->string('commune')->nullable();
            $table->unsignedInteger('min_weight_grams')->default(0);
            $table->unsignedInteger('max_weight_grams');
            $table->decimal('base_fee', 10, 2);
            $table->decimal('fee_per_kg', 10, 2)->default(0);
            $table->decimal('margin_percent', 5, 2)->default(0);
            $table->unsignedSmallInteger('minimum_days');
            $table->unsignedSmallInteger('maximum_days');
            $table->time('cutoff_time')->nullable();
            $table->json('service_days')->nullable();
            $table->unsignedInteger('daily_capacity')->default(0);
            $table->boolean('active')->default(false);
            $table->timestamps();

            $table->index(['origin_code', 'destination_id', 'mode', 'active']);
        });

        Schema::create('delivery_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('value');
            $table->timestamps();
        });

        DB::table('delivery_settings')->insert([
            'key' => 'free_threshold_eur',
            'value' => (string) config('services.delivery.free_threshold_eur', 150),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('commandes', function (Blueprint $table) {
            $table->decimal('items_subtotal', 10, 2)->nullable();
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->string('delivery_mode', 16)->nullable();
            $table->foreignId('delivery_destination_id')
                ->nullable()
                ->constrained('delivery_destinations')
                ->nullOnDelete();
            $table->foreignId('delivery_rate_id')
                ->nullable()
                ->constrained('delivery_rates')
                ->nullOnDelete();
            $table->string('delivery_quote_status', 24)->default('legacy');
            $table->unsignedSmallInteger('delivery_estimate_min_days')->nullable();
            $table->unsignedSmallInteger('delivery_estimate_max_days')->nullable();
            $table->timestamp('delivery_quote_expires_at')->nullable();
        });

        Schema::create('delivery_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained()->cascadeOnDelete();
            $table->foreignId('boutique_id')->constrained()->restrictOnDelete();
            $table->string('status', 32)->default('waiting');
            $table->unsignedInteger('weight_grams')->nullable();
            $table->decimal('length_cm', 8, 2)->nullable();
            $table->decimal('width_cm', 8, 2)->nullable();
            $table->decimal('height_cm', 8, 2)->nullable();
            $table->string('carrier_name')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('tracking_url')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->foreignId('ready_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('picked_up_at')->nullable();
            $table->foreignId('picked_up_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['commande_id', 'boutique_id', 'status']);
        });

        Schema::create('delivery_package_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('delivery_packages')->cascadeOnDelete();
            $table->foreignId('ligne_commande_id')->constrained('ligne_commandes')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['package_id', 'ligne_commande_id']);
        });

        Schema::create('delivery_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('delivery_packages')->nullOnDelete();
            $table->string('stage', 40);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_label')->nullable();
            $table->text('details')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['commande_id', 'occurred_at']);
        });

        $destinations = [
            ['AD', 'Andorre', 'Europe', 'Europe géographique'],
            ['AL', 'Albanie', 'Europe', 'Europe géographique'],
            ['AT', 'Autriche', 'Europe', 'Union européenne'],
            ['AX', 'Îles Åland', 'Europe', 'Territoire européen'],
            ['BA', 'Bosnie-Herzégovine', 'Europe', 'Europe géographique'],
            ['BE', 'Belgique', 'Europe', 'Union européenne'],
            ['BG', 'Bulgarie', 'Europe', 'Union européenne'],
            ['BY', 'Biélorussie', 'Europe', 'Europe géographique'],
            ['CH', 'Suisse', 'Europe', 'Europe géographique'],
            ['CY', 'Chypre', 'Europe', 'Union européenne'],
            ['CZ', 'Tchéquie', 'Europe', 'Union européenne'],
            ['DE', 'Allemagne', 'Europe', 'Union européenne'],
            ['DK', 'Danemark', 'Europe', 'Union européenne'],
            ['EE', 'Estonie', 'Europe', 'Union européenne'],
            ['ES', 'Espagne', 'Europe', 'Union européenne'],
            ['FI', 'Finlande', 'Europe', 'Union européenne'],
            ['FO', 'Îles Féroé', 'Europe', 'Territoire européen'],
            ['FR', 'France', 'Europe', 'Union européenne'],
            ['GB', 'Royaume-Uni', 'Europe', 'Europe géographique'],
            ['GG', 'Guernesey', 'Europe', 'Territoire européen'],
            ['GI', 'Gibraltar', 'Europe', 'Territoire européen'],
            ['GR', 'Grèce', 'Europe', 'Union européenne'],
            ['HR', 'Croatie', 'Europe', 'Union européenne'],
            ['HU', 'Hongrie', 'Europe', 'Union européenne'],
            ['IE', 'Irlande', 'Europe', 'Union européenne'],
            ['IM', 'Île de Man', 'Europe', 'Territoire européen'],
            ['IS', 'Islande', 'Europe', 'Europe géographique'],
            ['IT', 'Italie', 'Europe', 'Union européenne'],
            ['JE', 'Jersey', 'Europe', 'Territoire européen'],
            ['LI', 'Liechtenstein', 'Europe', 'Europe géographique'],
            ['LT', 'Lituanie', 'Europe', 'Union européenne'],
            ['LU', 'Luxembourg', 'Europe', 'Union européenne'],
            ['LV', 'Lettonie', 'Europe', 'Union européenne'],
            ['MC', 'Monaco', 'Europe', 'Europe géographique'],
            ['MD', 'Moldavie', 'Europe', 'Europe géographique'],
            ['ME', 'Monténégro', 'Europe', 'Europe géographique'],
            ['MK', 'Macédoine du Nord', 'Europe', 'Europe géographique'],
            ['MT', 'Malte', 'Europe', 'Union européenne'],
            ['NL', 'Pays-Bas', 'Europe', 'Union européenne'],
            ['NO', 'Norvège', 'Europe', 'Europe géographique'],
            ['PL', 'Pologne', 'Europe', 'Union européenne'],
            ['PT', 'Portugal', 'Europe', 'Union européenne'],
            ['RO', 'Roumanie', 'Europe', 'Union européenne'],
            ['RS', 'Serbie', 'Europe', 'Europe géographique'],
            ['RU', 'Russie', 'Europe', 'Europe géographique'],
            ['SE', 'Suède', 'Europe', 'Union européenne'],
            ['SI', 'Slovénie', 'Europe', 'Union européenne'],
            ['SK', 'Slovaquie', 'Europe', 'Union européenne'],
            ['SM', 'Saint-Marin', 'Europe', 'Europe géographique'],
            ['TR', 'Turquie', 'Europe', 'Europe géographique'],
            ['UA', 'Ukraine', 'Europe', 'Europe géographique'],
            ['VA', 'Vatican', 'Europe', 'Europe géographique'],
            ['XK', 'Kosovo', 'Europe', 'Europe géographique'],
            ['AM', 'Arménie', 'Europe', 'Europe géographique'],
            ['AZ', 'Azerbaïdjan', 'Europe', 'Europe géographique'],
            ['GE', 'Géorgie', 'Europe', 'Europe géographique'],
            ['KZ', 'Kazakhstan', 'Europe', 'Europe géographique'],
            ['MQ', 'Martinique', 'Caraïbes', 'Territoire français'],
            ['GP', 'Guadeloupe', 'Caraïbes', 'Territoire français'],
            ['SX', 'Saint-Martin', 'Caraïbes', 'Territoire néerlandais'],
            ['BL', 'Saint-Barthélemy', 'Caraïbes', 'Territoire français'],
            ['DM', 'Dominique', 'Caraïbes', 'État souverain'],
            ['LC', 'Sainte-Lucie', 'Caraïbes', 'État souverain'],
            ['BB', 'Barbade', 'Caraïbes', 'État souverain'],
            ['AG', 'Antigua-et-Barbuda', 'Caraïbes', 'État souverain'],
            ['KN', 'Saint-Christophe-et-Niévès', 'Caraïbes', 'État souverain'],
            ['VC', 'Saint-Vincent-et-les-Grenadines', 'Caraïbes', 'État souverain'],
            ['GD', 'Grenade', 'Caraïbes', 'État souverain'],
            ['TT', 'Trinité-et-Tobago', 'Caraïbes', 'État souverain'],
            ['JM', 'Jamaïque', 'Caraïbes', 'État souverain'],
            ['DO', 'République dominicaine', 'Caraïbes', 'État souverain'],
            ['HT', 'Haïti', 'Caraïbes', 'État souverain'],
            ['CU', 'Cuba', 'Caraïbes', 'État souverain'],
            ['PR', 'Porto Rico', 'Caraïbes', 'Territoire des États-Unis'],
            ['BS', 'Bahamas', 'Caraïbes', 'État souverain'],
        ];

        foreach ($destinations as [$code, $name, $region, $classification]) {
            DB::table('delivery_destinations')->insert([
                'code' => $code,
                'name' => $name,
                'region' => $region,
                'classification' => $classification,
                'active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_events');
        Schema::dropIfExists('delivery_package_lines');
        Schema::dropIfExists('delivery_packages');

        Schema::table('commandes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_destination_id');
            $table->dropConstrainedForeignId('delivery_rate_id');
            $table->dropColumn([
                'items_subtotal',
                'delivery_fee',
                'delivery_mode',
                'delivery_quote_status',
                'delivery_estimate_min_days',
                'delivery_estimate_max_days',
                'delivery_quote_expires_at',
            ]);
        });

        Schema::dropIfExists('delivery_rates');
        Schema::dropIfExists('delivery_settings');
        Schema::dropIfExists('delivery_destinations');

        Schema::table('produits', function (Blueprint $table) {
            $table->dropColumn([
                'express_enabled',
                'preparation_delay',
                'preparation_hours',
                'weight_grams',
                'length_cm',
                'width_cm',
                'height_cm',
            ]);
        });
    }
};
