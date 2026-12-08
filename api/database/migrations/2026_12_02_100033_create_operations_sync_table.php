<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table operations_sync — OperationSync (idempotence + conflits)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations_sync', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid_operation')->unique();  // une opération reçue deux fois est ignorée
            $table->unsignedBigInteger('appareil_id');
            $table->string('entite', 40);  // producteur, parcelle, distribution …
            $table->uuid('uuid_entite');
            $table->enum('action', ['create', 'update', 'delete']);
            $table->json('payload');
            $table->unsignedInteger('version_client')->nullable();
            $table->enum('statut', ['appliquee', 'conflit', 'refusee']);
            $table->string('code_erreur', 40)->nullable();  // PRODUCTEUR_REAFFECTE, VERSION_CONFLIT …
            $table->string('message', 255)->nullable();
            $table->timestamp('resolu_at')->nullable();
            $table->timestamp('recu_at');
            $table->index(['entite', 'uuid_entite'], 'idx_sync_entite');
            $table->foreign('appareil_id', 'fk_sync_app')->references('id')->on('appareils');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations_sync');
    }
};
