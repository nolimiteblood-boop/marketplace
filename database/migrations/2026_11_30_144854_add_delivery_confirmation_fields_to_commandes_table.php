<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->boolean('livraison_confirmee')->default(false);
            $table->string('livraison_confirmee_par')->nullable();
            $table->timestamp('livraison_confirmee_le')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropColumn([
                'livraison_confirmee',
                'livraison_confirmee_par',
                'livraison_confirmee_le',
            ]);
        });
    }
};