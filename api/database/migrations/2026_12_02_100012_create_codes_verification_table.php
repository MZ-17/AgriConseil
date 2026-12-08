<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table codes_verification — CodeVerification (codes SMS à usage unique)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codes_verification', function (Blueprint $table) {
            $table->id();
            $table->string('telephone', 15);
            $table->string('code_hash', 255);
            $table->enum('objet', ['connexion', 'reinitialisation']);
            $table->unsignedTinyInteger('tentatives')->default(0);
            $table->timestamp('expire_at');  // + 10 min
            $table->timestamp('utilise_at')->nullable();
            $table->timestamps();
            $table->index(['telephone'], 'idx_cv_tel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('codes_verification');
    }
};
