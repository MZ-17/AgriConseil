<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table paiements — Paiement
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('distribution_id');
            $table->enum('mode', ['orange_money', 'especes']);
            $table->enum('agregateur', ['cinetpay', 'notchpay'])->nullable();  // choix final en tâche 8
            $table->string('telephone_payeur', 15)->nullable();
            $table->unsignedInteger('montant_fcfa');
            $table->string('reference_interne', 40)->unique();  // PAY-20271015-8F3K2
            $table->string('reference_agregateur', 100)->nullable();
            $table->string('numero_recu', 30)->nullable();  // paiement en espèces
            $table->enum('statut', ['initie', 'en_attente', 'reussi', 'echoue', 'expire'])->default('initie');
            $table->json('payload_webhook')->nullable();
            $table->unsignedBigInteger('encaisse_par')->nullable();  // agent (espèces)
            $table->timestamp('confirme_at')->nullable();
            $table->timestamps();
            $table->index(['reference_agregateur'], 'idx_pay_ref_agr');
            $table->foreign('distribution_id', 'fk_pay_dis')->references('id')->on('distributions');
            $table->foreign('encaisse_par', 'fk_pay_agent')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
