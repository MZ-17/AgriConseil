<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table distributions_intrants — DistributionIntrant (une ligne du bon)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributions_intrants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('distribution_id');
            $table->unsignedBigInteger('intrant_id');
            $table->decimal('quantite', 10, 2);
            $table->unsignedInteger('prix_unitaire_fcfa');  // prix figés au moment de la distribution
            $table->unsignedInteger('prix_subventionne_fcfa');
            $table->unique(['distribution_id', 'intrant_id'], 'uq_ligne');
            $table->foreign('distribution_id', 'fk_di_dis')->references('id')->on('distributions');
            $table->foreign('intrant_id', 'fk_di_int')->references('id')->on('intrants');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distributions_intrants');
    }
};
