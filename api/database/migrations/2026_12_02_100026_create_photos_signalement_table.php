<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table photos_signalement — PhotoSignalement (1 à 3 par signalement)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos_signalement', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('signalement_maladie_id');
            $table->string('fichier_path', 255);
            $table->timestamps();
            $table->foreign('signalement_maladie_id', 'fk_photo_sig')->references('id')->on('signalements_maladies');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos_signalement');
    }
};
