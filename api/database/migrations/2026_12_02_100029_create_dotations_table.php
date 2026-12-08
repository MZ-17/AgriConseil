<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table dotations — Dotation (quantité allouée à un arrondissement)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dotations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('arrondissement_id');
            $table->unsignedBigInteger('campagne_agricole_id');
            $table->unsignedBigInteger('intrant_id');
            $table->decimal('quantite_allouee', 12, 2);
            $table->timestamps();
            $table->unique(['arrondissement_id', 'campagne_agricole_id', 'intrant_id'], 'uq_dotation');
            $table->foreign('arrondissement_id', 'fk_dot_arr')->references('id')->on('arrondissements');
            $table->foreign('campagne_agricole_id', 'fk_dot_camp')->references('id')->on('campagnes_agricoles');
            $table->foreign('intrant_id', 'fk_dot_int')->references('id')->on('intrants');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dotations');
    }
};
