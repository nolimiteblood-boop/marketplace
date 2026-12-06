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
        Schema::table('site_contact_settings', function (Blueprint $table) {
            $table->string('company_name', 150)->default('LeGrandMarché');
            $table->string('phone', 50)->nullable();
            $table->text('postal_address')->nullable();
            $table->string('availability_hours', 255)->nullable();
            $table->json('social_links')->nullable();
            $table->boolean('show_email')->default(true);
            $table->boolean('show_phone')->default(true);
            $table->boolean('show_address')->default(true);
            $table->boolean('show_hours')->default(true);
            $table->boolean('show_social_links')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_contact_settings', function (Blueprint $table) {
            $table->dropColumn([
                'company_name',
                'phone',
                'postal_address',
                'availability_hours',
                'social_links',
                'show_email',
                'show_phone',
                'show_address',
                'show_hours',
                'show_social_links',
            ]);
        });
    }
};
