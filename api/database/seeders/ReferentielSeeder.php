<?php

namespace Database\Seeders;

use App\Models\Arrondissement;
use App\Models\CalendrierCultural;
use App\Models\CampagneAgricole;
use App\Models\Culture;
use App\Models\Departement;
use App\Models\Intrant;
use App\Models\Maladie;
use App\Models\ModeleSms;
use App\Models\Organisation;
use App\Models\Parametre;
use App\Models\Region;
use App\Models\Village;
use App\Models\ZoneAgroecologique;
use Illuminate\Database\Seeder;

/**
 * Territoire et référentiels. Peut être relancé sans créer de doublons (recherche par code).
 * php artisan db:seed --class=ReferentielSeeder
 */
class ReferentielSeeder extends Seeder
{
    public function run(): void
    {
        $t = require __DIR__.'/data/territoire.php';
        $r = require __DIR__.'/data/referentiels.php';

        // Zones agroécologiques
        $zones = [];
        foreach ($t['zones'] as $z) {
            $zones[$z['code']] = ZoneAgroecologique::updateOrCreate(['code' => $z['code']], $z);
        }

        // Régions → départements → arrondissements → villages
        foreach ($t['regions'] as $reg) {
            $region = Region::updateOrCreate(['code' => $reg['code']], ['nom' => $reg['nom']]);
            foreach ($reg['departements'] as $dep) {
                $departement = Departement::firstOrCreate(['region_id' => $region->id, 'nom' => $dep['nom']]);
                foreach ($dep['arrondissements'] as [$code, $nom, $zone, $lat, $lng, $villages]) {
                    $arr = Arrondissement::updateOrCreate(['code' => $code], [
                        'departement_id' => $departement->id,
                        'zone_agroecologique_id' => $zones[$zone]->id,
                        'nom' => $nom, 'latitude' => $lat, 'longitude' => $lng,
                    ]);
                    foreach ($villages as $i => $v) {
                        // villages répartis autour du chef-lieu (démonstration)
                        $angle = 2 * M_PI * $i / max(count($villages), 1);
                        Village::updateOrCreate(['arrondissement_id' => $arr->id, 'nom' => $v], [
                            'latitude' => round($lat + 0.04 * sin($angle), 7),
                            'longitude' => round($lng + 0.04 * cos($angle), 7),
                        ]);
                    }
                }
            }
        }

        foreach ($t['organisations'] as $o) {
            $village = Village::where('nom', $o['village'])->firstOrFail();
            Organisation::firstOrCreate(['village_id' => $village->id, 'nom' => $o['nom']], ['type' => $o['type']]);
        }

        // Cultures
        $cultures = [];
        foreach ($r['cultures'] as [$code, $fr, $en, $type, $rend, $cycle, $couleur]) {
            $cultures[$code] = Culture::updateOrCreate(['code' => $code], [
                'nom_fr' => $fr, 'nom_en' => $en, 'type' => $type, 'rendement_reference_t_ha' => $rend,
                'cycle_jours' => $cycle, 'couleur_carte' => $couleur,
            ]);
        }

        foreach ($r['campagnes'] as $c) {
            CampagneAgricole::updateOrCreate(['libelle' => $c['libelle']], $c);
        }

        foreach ($r['intrants'] as [$code, $fr, $en, $type, $unite, $prix, $subv, $plafond]) {
            Intrant::updateOrCreate(['code' => $code], [
                'nom_fr' => $fr, 'nom_en' => $en, 'type' => $type, 'unite' => $unite,
                'prix_unitaire_fcfa' => $prix, 'prix_subventionne_fcfa' => $subv, 'plafond_par_ha' => $plafond, 'actif' => true,
            ]);
        }

        foreach ($r['maladies'] as [$culture, $fr, $en, $type, $sfr, $sen, $tfr, $ten]) {
            Maladie::updateOrCreate(['culture_id' => $cultures[$culture]->id, 'nom_fr' => $fr], [
                'nom_en' => $en, 'type' => $type, 'symptomes_fr' => $sfr, 'symptomes_en' => $sen,
                'traitement_fr' => $tfr, 'traitement_en' => $ten,
            ]);
        }

        foreach ($r['calendrier'] as [$culture, $zone, $type, $tfr, $ten, $cfr, $cen, $sfr, $sen, $mode, $jas, $mois, $jour, $duree]) {
            CalendrierCultural::updateOrCreate([
                'culture_id' => $cultures[$culture]->id, 'zone_agroecologique_id' => $zones[$zone]->id, 'titre_fr' => $tfr,
            ], [
                'type_activite' => $type, 'titre_en' => $ten, 'conseil_fr' => $cfr, 'conseil_en' => $cen,
                'sms_fr' => $sfr, 'sms_en' => $sen, 'mode_planification' => $mode, 'jours_apres_semis' => $jas,
                'mois_debut' => $mois, 'jour_debut' => $jour, 'duree_jours' => $duree,
            ]);
        }

        foreach ($r['modeles_sms'] as [$code, $type, $fr, $en]) {
            ModeleSms::updateOrCreate(['code' => $code], ['type' => $type, 'contenu_fr' => $fr, 'contenu_en' => $en, 'actif' => true]);
        }

        foreach ($r['parametres'] as [$cle, $valeur, $description]) {
            Parametre::updateOrCreate(['cle' => $cle], ['valeur' => $valeur, 'description' => $description]);
        }
    }
}
