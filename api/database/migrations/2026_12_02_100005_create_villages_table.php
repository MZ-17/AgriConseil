<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table villages — Village
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('villages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('arrondissement_id');
            $table->string('nom', 100);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
            $table->unique(['arrondissement_id', 'nom'], 'uq_village');
            $table->foreign('arrondissement_id', 'fk_vil_arr')->references('id')->on('arrondissements');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villages');
    }
};
