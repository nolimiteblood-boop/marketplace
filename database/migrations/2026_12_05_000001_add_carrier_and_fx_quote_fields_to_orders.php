<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->string('currency', 3)->default('eur');
            $table->decimal('fx_rate_to_eur', 20, 10)->nullable();
            $table->timestamp('fx_rate_at')->nullable();
            $table->string('fx_source', 20)->nullable();
            $table->string('delivery_provider', 20)->default('manual');
            $table->string('delivery_carrier_name')->nullable();
            $table->string('delivery_service_code', 80)->nullable();
            $table->string('delivery_service_name')->nullable();
            $table->string('delivery_provider_quote_id', 120)->nullable();
            $table->decimal('delivery_provider_amount', 12, 2)->nullable();
            $table->string('delivery_provider_currency', 3)->nullable();
            $table->decimal('delivery_provider_fx_rate_to_eur', 20, 10)->nullable();
            $table->timestamp('delivery_provider_fx_at')->nullable();
            $table->timestamp('delivery_estimate_at')->nullable();
        });

        DB::table('delivery_settings')->insert([
            [
                'key' => 'fx_enabled',
                'value' => '0',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'fedex_enabled',
                'value' => '0',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'fedex_test_mode',
                'value' => '1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'fedex_margin_percent',
                'value' => '0',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'fedex_normal_service_types',
                'value' => '[]',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'fedex_express_service_types',
                'value' => '[]',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('delivery_settings')
            ->whereIn('key', [
                'fx_enabled',
                'fedex_enabled',
                'fedex_test_mode',
                'fedex_margin_percent',
                'fedex_normal_service_types',
                'fedex_express_service_types',
            ])
            ->delete();

        Schema::table('commandes', function (Blueprint $table) {
            $table->dropColumn([
                'currency',
                'fx_rate_to_eur',
                'fx_rate_at',
                'fx_source',
                'delivery_provider',
                'delivery_carrier_name',
                'delivery_service_code',
                'delivery_service_name',
                'delivery_provider_quote_id',
                'delivery_provider_amount',
                'delivery_provider_currency',
                'delivery_provider_fx_rate_to_eur',
                'delivery_provider_fx_at',
                'delivery_estimate_at',
            ]);
        });
    }
};
