<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table journal_activites — JournalActivite (écrit par JournalObserver)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_activites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->enum('action', ['creation', 'modification', 'masquage', 'restauration', 'reaffectation', 'connexion', 'deconnexion', 'export', 'envoi_sms', 'paiement', 'revocation']);
            $table->string('sujet_type', 60)->nullable();  // App\Models\Producteur …
            $table->unsignedBigInteger('sujet_id')->nullable();
            $table->json('details')->nullable();  // avant / après
            $table->string('ip', 45)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['sujet_type', 'sujet_id'], 'idx_journal_sujet');
            $table->foreign('user_id', 'fk_journal_user')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_activites');
    }
};
