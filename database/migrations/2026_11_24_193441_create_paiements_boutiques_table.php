
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements_boutiques', function (Blueprint $table) {
            $table->id();

            $table->foreignId('commande_id')
                ->constrained('commandes')
                ->cascadeOnDelete();

            $table->foreignId('boutique_id')
                ->constrained('boutiques')
                ->restrictOnDelete();

            $table->decimal('montant_brut', 10, 2)->default(0);
            $table->decimal('commission_plateforme', 10, 2)->default(0);
            $table->decimal('montant_net', 10, 2)->default(0);

            $table->string('statut_paiement')->default('en_attente');
            $table->string('stripe_transfer_id')->nullable()->unique();

            $table->timestamps();

            $table->unique(['commande_id', 'boutique_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements_boutiques');
    }
};
