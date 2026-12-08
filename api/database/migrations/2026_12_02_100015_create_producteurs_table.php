<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table producteurs — Producteur
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producteurs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();  // identifiant public (URL), généré par le mobile
            $table->string('code_producteur', 25)->nullable()->unique();  // AGC-OBA-2027-00042 (attribué par le serveur)
            $table->unsignedBigInteger('user_id')->nullable()->unique();  // compte mobile éventuel
            $table->unsignedBigInteger('agent_id')->nullable();  // NULL = non assigné (agent parti)
            $table->unsignedBigInteger('village_id');
            $table->unsignedBigInteger('organisation_id')->nullable();
            $table->string('nom', 80);
            $table->string('prenom', 80)->nullable();
            $table->enum('sexe', ['M', 'F']);
            $table->date('date_naissance')->nullable();
            $table->unsignedSmallInteger('annee_naissance')->nullable();
            $table->string('telephone', 15);  // non unique (téléphone partagé)
            $table->enum('langue', ['fr', 'en'])->default('fr');
            $table->string('point_repere', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->timestamp('consentement_at');  // obligatoire à la création
            $table->boolean('sms_actif')->default(true);  // FALSE après STOP
            $table->enum('statut', ['brouillon', 'valide'])->default('brouillon');
            $table->string('motif_rejet', 255)->nullable();
            $table->unsignedInteger('version')->default(1);  // contrôle des conflits (409)
            $table->timestamps();
            $table->softDeletes();  // deleted_at = « masqué »
            $table->index(['nom', 'prenom', 'annee_naissance', 'village_id'], 'idx_prod_doublon');
            $table->index(['telephone'], 'idx_prod_tel');
            $table->foreign('user_id', 'fk_prod_user')->references('id')->on('users');
            $table->foreign('agent_id', 'fk_prod_agent')->references('id')->on('users');
            $table->foreign('village_id', 'fk_prod_vil')->references('id')->on('villages');
            $table->foreign('organisation_id', 'fk_prod_org')->references('id')->on('organisations');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producteurs');
    }
};
