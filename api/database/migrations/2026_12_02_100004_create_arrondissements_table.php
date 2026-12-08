<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table arrondissements — Arrondissement
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arrondissements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('departement_id');
            $table->unsignedBigInteger('zone_agroecologique_id');
            $table->string('code', 5)->unique();  // OBA (Obala)
            $table->string('nom', 80);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
            $table->foreign('departement_id', 'fk_arr_dep')->references('id')->on('departements');
            $table->foreign('zone_agroecologique_id', 'fk_arr_zae')->references('id')->on('zones_agroecologiques');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arrondissements');
    }
};
