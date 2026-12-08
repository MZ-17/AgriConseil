<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Table calendriers_culturaux — CalendrierCultural (une activité par ligne)
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendriers_culturaux', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('culture_id');
            $table->unsignedBigInteger('zone_agroecologique_id');
            $table->enum('type_activite', ['preparation_sol', 'semis', 'fertilisation', 'traitement', 'sarclage', 'recolte', 'autre']);
            $table->string('titre_fr', 120);
            $table->string('titre_en', 120);
            $table->text('conseil_fr');
            $table->text('conseil_en');
            $table->string('sms_fr', 160);
            $table->string('sms_en', 160);
            $table->enum('mode_planification', ['apres_semis', 'calendaire']);
            $table->smallInteger('jours_apres_semis')->nullable();
            $table->unsignedTinyInteger('mois_debut')->nullable();
            $table->unsignedTinyInteger('jour_debut')->nullable();
            $table->unsignedSmallInteger('duree_jours')->default(1);
            $table->timestamps();
            $table->foreign('culture_id', 'fk_cal_cult')->references('id')->on('cultures');
            $table->foreign('zone_agroecologique_id', 'fk_cal_zae')->references('id')->on('zones_agroecologiques');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendriers_culturaux');
    }
};
