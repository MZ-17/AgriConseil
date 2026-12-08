<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table maladies — Maladie (catalogue)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maladies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('culture_id');
            $table->string('nom_fr', 120);  // Pourriture brune des cabosses
            $table->string('nom_en', 120);  // Black pod disease
            $table->enum('type', ['maladie', 'ravageur', 'carence']);
            $table->text('symptomes_fr');
            $table->text('symptomes_en');
            $table->text('traitement_fr');
            $table->text('traitement_en');
            $table->string('photo_reference_path', 255)->nullable();
            $table->timestamps();
            $table->foreign('culture_id', 'fk_mal_cult')->references('id')->on('cultures');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maladies');
    }
};
