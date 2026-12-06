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
        foreach (['boutiques', 'demande_commercants'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('address_line_1')->nullable();
                $table->string('address_line_2')->nullable();
                $table->string('address_postal_code', 20)->nullable();
                $table->string('address_city', 120)->nullable();
                $table->string('address_country', 120)->nullable();
            });
        }

        Schema::table('boutiques', function (Blueprint $table) {
            $table->boolean('address_public')->default(false);
            $table->string('contact_title', 150)->nullable();
            $table->text('contact_instructions')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('boutiques', function (Blueprint $table) {
            $table->dropColumn([
                'address_line_1',
                'address_line_2',
                'address_postal_code',
                'address_city',
                'address_country',
                'address_public',
                'contact_title',
                'contact_instructions',
            ]);
        });

        Schema::table('demande_commercants', function (Blueprint $table) {
            $table->dropColumn([
                'address_line_1',
                'address_line_2',
                'address_postal_code',
                'address_city',
                'address_country',
            ]);
        });
    }
};
