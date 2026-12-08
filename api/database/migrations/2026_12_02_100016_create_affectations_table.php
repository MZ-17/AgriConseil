<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table affectations — Affectation (historique producteur ↔ agent)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affectations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('producteur_id');
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('affecte_par')->nullable();  // délégué / admin ; NULL = agent créateur
            $table->timestamp('date_debut');
            $table->timestamp('date_fin')->nullable();  // NULL = affectation en cours
            $table->string('motif', 255)->nullable();
            $table->timestamps();
            $table->index(['producteur_id', 'date_fin'], 'idx_aff_en_cours');
            $table->foreign('producteur_id', 'fk_aff_prod')->references('id')->on('producteurs');
            $table->foreign('agent_id', 'fk_aff_agent')->references('id')->on('users');
            $table->foreign('affecte_par', 'fk_aff_par')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affectations');
    }
};
