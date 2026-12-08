<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table cultures — Culture
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cultures', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();  // CACAO, MAIS, MANIOC
            $table->string('nom_fr', 80);
            $table->string('nom_en', 80);
            $table->enum('type', ['vivriere', 'rente', 'maraichere']);
            $table->decimal('rendement_reference_t_ha', 6, 2);
            $table->unsignedSmallInteger('cycle_jours')->nullable();
            $table->char('couleur_carte', 7)->default('#2E7D32');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cultures');
    }
};
