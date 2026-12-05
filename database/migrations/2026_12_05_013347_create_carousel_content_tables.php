<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('carousel_product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_id')->unique()->constrained('produits')->cascadeOnDelete();
            $table->string('image_path');
            $table->timestamps();
        });

        Schema::create('carousel_promotions', function (Blueprint $table) {
            $table->id();
            $table->string('text', 500);
            $table->string('image_path');
            $table->string('destination_url', 2048);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'sort_order', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carousel_promotions');
        Schema::dropIfExists('carousel_product_images');
    }
};
