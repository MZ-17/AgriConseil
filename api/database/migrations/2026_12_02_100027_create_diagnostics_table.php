<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table diagnostics — Diagnostic (au plus un par signalement)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnostics', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('signalement_maladie_id')->unique();
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('maladie_id')->nullable();  // NULL = « autre »
            $table->string('autre_maladie', 150)->nullable();
            $table->enum('gravite', ['faible', 'moyenne', 'forte']);
            $table->string('recommandation', 480);
            $table->timestamp('diagnostique_at');
            $table->timestamps();
            $table->foreign('signalement_maladie_id', 'fk_diag_sig')->references('id')->on('signalements_maladies');
            $table->foreign('agent_id', 'fk_diag_agent')->references('id')->on('users');
            $table->foreign('maladie_id', 'fk_diag_mal')->references('id')->on('maladies');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostics');
    }
};
