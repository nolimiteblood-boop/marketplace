<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
        });

        Schema::table('boutiques', function (Blueprint $table) {
            $table->string('type_boutique')->nullable();
            $table->string('categorie_boutique')->nullable();
        });

        Schema::table('demande_commercants', function (Blueprint $table) {
            $table->string('type_boutique')->nullable();
            $table->string('categorie_boutique')->nullable();
        });

        Schema::create('boutique_specialites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('boutique_id')->constrained()->cascadeOnDelete();
            $table->foreignId('categorie_id')->constrained('categories')->restrictOnDelete();
            $table->unique(['boutique_id', 'categorie_id'], 'boutique_specialites_unique');
        });

        Schema::create('demande_commercant_specialites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_commercant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('categorie_id')->constrained('categories')->restrictOnDelete();
            $table->unique(['demande_commercant_id', 'categorie_id'], 'demande_specialites_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demande_commercant_specialites');
        Schema::dropIfExists('boutique_specialites');

        Schema::table('demande_commercants', function (Blueprint $table) {
            $table->dropColumn(['type_boutique', 'categorie_boutique']);
        });

        Schema::table('boutiques', function (Blueprint $table) {
            $table->dropColumn(['type_boutique', 'categorie_boutique']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn('parent_id');
        });
    }
};
