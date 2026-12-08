<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table parcelles — Parcelle
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parcelles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('producteur_id');
            $table->unsignedBigInteger('releve_par')->nullable();  // agent
            $table->string('nom', 100);
            $table->json('polygone');  // GeoJSON Polygon [[lng,lat],…]
            $table->unsignedSmallInteger('nb_sommets');
            $table->decimal('superficie_ha', 10, 4);  // calcul serveur (fait foi)
            $table->decimal('superficie_mobile_ha', 10, 4)->nullable();  // calcul téléphone (contrôle d'écart)
            $table->decimal('perimetre_m', 10, 1)->nullable();
            $table->decimal('precision_moyenne_m', 5, 1)->nullable();
            $table->enum('mode_releve', ['marche', 'sommets']);
            $table->decimal('centroide_lat', 10, 7)->nullable();
            $table->decimal('centroide_lng', 10, 7)->nullable();
            $table->timestamp('releve_le')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();  // deleted_at = « masqué »
            $table->index(['centroide_lat', 'centroide_lng'], 'idx_parc_centroide');  // filtre ?bbox= de la carte
            $table->foreign('producteur_id', 'fk_parc_prod')->references('id')->on('producteurs');
            $table->foreign('releve_par', 'fk_parc_agent')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parcelles');
    }
};
