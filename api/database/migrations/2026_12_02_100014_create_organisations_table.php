<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table organisations — Organisation (GIC, coopérative)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('village_id');
            $table->string('nom', 150);
            $table->enum('type', ['gic', 'cooperative', 'association']);
            $table->string('telephone', 15)->nullable();
            $table->timestamps();
            $table->foreign('village_id', 'fk_org_village')->references('id')->on('villages');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organisations');
    }
};
