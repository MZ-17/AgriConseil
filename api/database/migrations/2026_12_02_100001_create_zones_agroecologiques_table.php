<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table zones_agroecologiques — ZoneAgroecologique
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zones_agroecologiques', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();  // ZAE1 … ZAE5
            $table->string('nom_fr', 120);
            $table->string('nom_en', 120);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zones_agroecologiques');
    }
};
