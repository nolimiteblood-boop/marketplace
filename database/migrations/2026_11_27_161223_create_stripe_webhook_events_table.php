
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stripe_webhook_events', function (Blueprint $table) {
            $table->id();

            // Identifiant unique de l'événement envoyé par Stripe
            $table->string('stripe_event_id')->unique();

            // Type d'événement Stripe
            $table->string('event_type');

            // État du traitement
            $table->string('status')->default('processing');

            // Date de traitement réussi
            $table->timestamp('processed_at')->nullable();

            // Informations complémentaires en cas d'erreur
            $table->text('error_message')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_webhook_events');
    }
};
