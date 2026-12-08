<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table distributions — Distribution (le bon : en-tête)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('numero', 25)->nullable()->unique();  // DIS-OBA-2027-00012
            $table->unsignedBigInteger('producteur_id');
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('campagne_agricole_id');
            $table->unsignedInteger('montant_total_fcfa');  // Σ quantité × prix unitaire
            $table->unsignedInteger('quote_part_fcfa');  // Σ quantité × prix subventionné
            $table->enum('statut', ['en_attente_paiement', 'payee', 'remise', 'annulee'])->default('en_attente_paiement');
            $table->string('photo_bon_path', 255)->nullable();
            $table->timestamp('remise_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();  // deleted_at = « masqué »
            $table->foreign('producteur_id', 'fk_dis_prod')->references('id')->on('producteurs');
            $table->foreign('agent_id', 'fk_dis_agent')->references('id')->on('users');
            $table->foreign('campagne_agricole_id', 'fk_dis_camp')->references('id')->on('campagnes_agricoles');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distributions');
    }
};
