<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table pieces_producteur — PieceProducteur
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pieces_producteur', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('producteur_id');
            $table->enum('type', ['cni_recto', 'cni_verso', 'carte_membre', 'attestation', 'autre']);
            $table->string('fichier_path', 255);  // disque privé
            $table->timestamps();
            $table->softDeletes();  // deleted_at = « masqué »
            $table->foreign('producteur_id', 'fk_piece_prod')->references('id')->on('producteurs');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pieces_producteur');
    }
};
