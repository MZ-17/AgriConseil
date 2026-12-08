<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table modeles_sms — ModeleSms (textes types FR/EN)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modeles_sms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();  // ALERTE_PLUIE, RECU_PAIEMENT, CODE_CONNEXION …
            $table->enum('type', ['conseil', 'meteo', 'phytosanitaire', 'diagnostic', 'systeme']);
            $table->string('contenu_fr', 480);  // variables {nom}, {culture}, {montant}
            $table->string('contenu_en', 480);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modeles_sms');
    }
};
