<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table agent_village — secteur couvert par un agent (pivot)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_village', function (Blueprint $table) {
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('village_id');
            $table->primary(['agent_id', 'village_id']);
            $table->foreign('agent_id', 'fk_av_agent')->references('id')->on('users');
            $table->foreign('village_id', 'fk_av_village')->references('id')->on('villages');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_village');
    }
};
