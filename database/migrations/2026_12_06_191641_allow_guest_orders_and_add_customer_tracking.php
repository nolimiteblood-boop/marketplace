<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('customer_first_name', 100)->nullable();
            $table->string('customer_last_name', 100)->nullable();
            $table->string('customer_email')->nullable();
            $table->text('tracking_token')->nullable();
            $table->string('tracking_token_hash', 64)->nullable()->unique();
            $table->timestamp('confirmation_email_sent_at')->nullable();
        });

        Schema::table('adresse_livraisons', function (Blueprint $table) {
            $table->string('complement_adresse', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('commandes')->whereNull('user_id')->exists()) {
            throw new RuntimeException(
                'Guest orders exist; migrate them before rolling back guest checkout.'
            );
        }

        Schema::table('adresse_livraisons', function (Blueprint $table) {
            $table->dropColumn('complement_adresse');
        });

        Schema::table('commandes', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->dropUnique(['tracking_token_hash']);
            $table->dropColumn([
                'customer_first_name',
                'customer_last_name',
                'customer_email',
                'tracking_token',
                'tracking_token_hash',
                'confirmation_email_sent_at',
            ]);
        });
    }
};
