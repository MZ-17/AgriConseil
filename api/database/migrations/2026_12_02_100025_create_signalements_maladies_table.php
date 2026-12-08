<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table signalements_maladies — SignalementMaladie
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signalements_maladies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code_suivi', 20)->nullable()->unique();  // SIG-2027-000123
            $table->unsignedBigInteger('producteur_id');
            $table->unsignedBigInteger('parcelle_id')->nullable();
            $table->unsignedBigInteger('culture_id');
            $table->unsignedBigInteger('saisi_par');  // compte producteur ou agent
            $table->string('description', 500)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('statut', ['nouveau', 'en_cours', 'diagnostique', 'clos'])->default('nouveau');  // enum StatutSignalement
            $table->timestamp('escalade_at')->nullable();  // après 48 h sans prise en charge
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();  // deleted_at = « masqué »
            $table->index(['statut'], 'idx_sig_statut');
            $table->foreign('producteur_id', 'fk_sig_prod')->references('id')->on('producteurs');
            $table->foreign('parcelle_id', 'fk_sig_parc')->references('id')->on('parcelles');
            $table->foreign('culture_id', 'fk_sig_cult')->references('id')->on('cultures');
            $table->foreign('saisi_par', 'fk_sig_user')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signalements_maladies');
    }
};
