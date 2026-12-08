<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table users — User
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nom', 80);
            $table->string('prenom', 80)->nullable();
            $table->string('telephone', 15)->unique();  // +2376XXXXXXXX
            $table->string('email', 150)->nullable()->unique();
            $table->string('password', 255)->nullable();  // NULL : producteur (code SMS)
            $table->enum('role', ['admin', 'delegue', 'agent', 'producteur']);  // enum App\Enums\Role
            $table->enum('langue', ['fr', 'en'])->default('fr');
            $table->boolean('actif')->default(true);
            $table->unsignedBigInteger('arrondissement_id')->nullable();  // délégué / agent
            $table->unsignedBigInteger('cree_par')->nullable();  // admin (délégué) ou délégué (agent)
            $table->timestamp('derniere_connexion_at')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();  // deleted_at = « masqué »
            $table->foreign('arrondissement_id', 'fk_user_arr')->references('id')->on('arrondissements');
            $table->foreign('cree_par', 'fk_user_crea')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
