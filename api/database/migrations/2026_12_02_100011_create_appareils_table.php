<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table appareils — Appareil
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appareils', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();  // généré par le téléphone
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('token_id')->nullable();  // personal_access_tokens.id (Sanctum)
            $table->string('nom', 100);  // « Tecno Spark 10 »
            $table->enum('plateforme', ['android', 'ios', 'web']);
            $table->string('version_app', 20)->nullable();
            $table->string('fcm_token', 255)->nullable();
            $table->string('curseur_sync', 40)->nullable();
            $table->timestamp('derniere_synchro_at')->nullable();
            $table->timestamp('revoque_at')->nullable();
            $table->timestamps();
            $table->foreign('user_id', 'fk_app_user')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appareils');
    }
};
