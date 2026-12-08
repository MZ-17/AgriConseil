<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table intrants — Intrant (catalogue)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intrants', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();  // NPK-20-10-10
            $table->string('nom_fr', 120);
            $table->string('nom_en', 120);
            $table->enum('type', ['engrais', 'semence', 'phytosanitaire']);
            $table->enum('unite', ['sac_50kg', 'kg', 'litre', 'plant', 'sachet']);
            $table->unsignedInteger('prix_unitaire_fcfa');
            $table->unsignedInteger('prix_subventionne_fcfa');  // part payée par le producteur
            $table->decimal('plafond_par_ha', 8, 2);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intrants');
    }
};
