<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table sms_logs — SmsLog (un SMS envoyé à un producteur)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campagne_sms_id')->nullable();
            $table->unsignedBigInteger('producteur_id')->nullable();  // NULL = SMS de code de connexion
            $table->unsignedBigInteger('calendrier_cultural_id')->nullable();  // conseil automatique
            $table->unsignedBigInteger('culture_parcelle_id')->nullable();
            $table->string('telephone', 15);
            $table->enum('langue', ['fr', 'en']);
            $table->string('contenu', 480);  // texte translittéré GSM-7
            $table->unsignedTinyInteger('nb_segments')->default(1);
            $table->enum('statut', ['en_attente', 'envoye', 'delivre', 'echec'])->default('en_attente');  // enum StatutSms
            $table->string('fournisseur_message_id', 100)->nullable();
            $table->unsignedTinyInteger('tentatives')->default(0);
            $table->string('erreur', 255)->nullable();
            $table->timestamp('envoye_at')->nullable();
            $table->timestamp('delivre_at')->nullable();
            $table->timestamps();
            $table->unique(['calendrier_cultural_id', 'culture_parcelle_id'], 'uq_conseil_unique');  // jamais 2 fois le même conseil
            $table->unique(['campagne_sms_id', 'telephone'], 'uq_campagne_tel');  // 1 SMS par numéro et par campagne
            $table->index(['statut'], 'idx_sms_statut');
            $table->index(['fournisseur_message_id'], 'idx_sms_fournisseur');
            $table->foreign('campagne_sms_id', 'fk_sms_camp')->references('id')->on('campagnes_sms');
            $table->foreign('producteur_id', 'fk_sms_prod')->references('id')->on('producteurs');
            $table->foreign('calendrier_cultural_id', 'fk_sms_cal')->references('id')->on('calendriers_culturaux');
            $table->foreign('culture_parcelle_id', 'fk_sms_cp')->references('id')->on('cultures_parcelles');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
