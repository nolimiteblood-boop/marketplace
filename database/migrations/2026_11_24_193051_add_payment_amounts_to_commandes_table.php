
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->decimal('commission_plateforme', 10, 2)->default(0);
            $table->decimal('montant_commercants', 10, 2)->default(0);
            $table->string('stripe_checkout_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropUnique(['stripe_checkout_session_id']);
            $table->dropUnique(['stripe_payment_intent_id']);

            $table->dropColumn([
                'commission_plateforme',
                'montant_commercants',
                'stripe_checkout_session_id',
                'stripe_payment_intent_id',
            ]);
        });
    }
};
