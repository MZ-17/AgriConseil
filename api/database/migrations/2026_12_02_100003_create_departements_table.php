<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table departements — Departement
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('region_id');
            $table->string('nom', 80);
            $table->timestamps();
            $table->foreign('region_id', 'fk_dep_region')->references('id')->on('regions');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departements');
    }
};
