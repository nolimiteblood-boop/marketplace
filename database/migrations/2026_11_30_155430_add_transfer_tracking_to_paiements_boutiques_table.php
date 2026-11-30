<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements_boutiques', function (Blueprint $table) {
            $table->string('stripe_transfer_status')
                ->nullable()
                ->after('stripe_transfer_id');

            $table->text('stripe_transfer_error')
                ->nullable()
                ->after('stripe_transfer_status');
        });
    }

    public function down(): void
    {
        Schema::table('paiements_boutiques', function (Blueprint $table) {
            $table->dropColumn([
                'stripe_transfer_status',
                'stripe_transfer_error',
            ]);
        });
    }
};
