<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table campagnes_agricoles — CampagneAgricole
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campagnes_agricoles', function (Blueprint $table) {
            $table->id();
            $table->string('libelle', 40)->unique();  // 2027-A
            $table->unsignedSmallInteger('annee');
            $table->enum('saison', ['A', 'B', 'unique']);
            $table->date('date_debut');
            $table->date('date_fin');
            $table->boolean('active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campagnes_agricoles');
    }
};
