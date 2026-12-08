<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table campagnes_sms — CampagneSms
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campagnes_sms', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->enum('type', ['conseil', 'meteo', 'phytosanitaire', 'diagnostic', 'systeme']);
            $table->enum('origine', ['delegue', 'admin', 'agent', 'calendrier', 'meteo']);
            $table->unsignedBigInteger('modele_sms_id')->nullable();
            $table->string('titre', 120);
            $table->string('message_fr', 480);
            $table->string('message_en', 480);
            $table->json('criteres')->nullable();  // {villages:[…], cultures:[…], producteurs:[…]}
            $table->unsignedBigInteger('arrondissement_id')->nullable();  // NULL = plusieurs / national
            $table->enum('statut', ['brouillon', 'en_attente_validation', 'planifiee', 'en_cours', 'terminee', 'rejetee', 'annulee'])->default('brouillon');
            $table->timestamp('planifiee_pour')->nullable();
            $table->unsignedInteger('nb_destinataires')->default(0);
            $table->unsignedTinyInteger('nb_segments')->default(1);
            $table->unsignedInteger('cout_estime_fcfa')->default(0);
            $table->unsignedBigInteger('cree_par')->nullable();  // NULL = automatique
            $table->unsignedBigInteger('valide_par')->nullable();
            $table->timestamp('valide_at')->nullable();
            $table->string('motif_rejet', 255)->nullable();
            $table->timestamps();
            $table->foreign('modele_sms_id', 'fk_csms_mod')->references('id')->on('modeles_sms');
            $table->foreign('arrondissement_id', 'fk_csms_arr')->references('id')->on('arrondissements');
            $table->foreign('cree_par', 'fk_csms_crea')->references('id')->on('users');
            $table->foreign('valide_par', 'fk_csms_val')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campagnes_sms');
    }
};
