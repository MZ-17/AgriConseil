<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table cultures_parcelles — CultureParcelle (culture pratiquée sur une parcelle pour une campagne)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cultures_parcelles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('parcelle_id');
            $table->unsignedBigInteger('culture_id');
            $table->unsignedBigInteger('campagne_agricole_id');
            $table->decimal('superficie_cultivee_ha', 10, 4);  // Σ ≤ superficie de la parcelle
            $table->date('date_semis')->nullable();
            $table->string('variete', 80)->nullable();
            $table->decimal('rendement_observe_t_ha', 6, 2)->nullable();  // remplace la référence s'il est saisi
            $table->enum('statut', ['en_cours', 'recoltee', 'abandonnee'])->default('en_cours');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();  // deleted_at = « masqué »
            $table->foreign('parcelle_id', 'fk_cp_parc')->references('id')->on('parcelles');
            $table->foreign('culture_id', 'fk_cp_cult')->references('id')->on('cultures');
            $table->foreign('campagne_agricole_id', 'fk_cp_camp')->references('id')->on('campagnes_agricoles');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cultures_parcelles');
    }
};
