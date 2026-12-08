<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Affectation;
use App\Models\Arrondissement;
use App\Models\CampagneAgricole;
use App\Models\CampagneSms;
use App\Models\Culture;
use App\Models\CultureParcelle;
use App\Models\Diagnostic;
use App\Models\Distribution;
use App\Models\DistributionIntrant;
use App\Models\Dotation;
use App\Models\Intrant;
use App\Models\Maladie;
use App\Models\Organisation;
use App\Models\Paiement;
use App\Models\Parcelle;
use App\Models\Producteur;
use App\Models\SignalementMaladie;
use App\Models\SmsLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Données de démonstration pour les écrans et les tests : producteurs, parcelles, cultures,
 * dotations, bons d'intrants, paiements, signalements et une campagne SMS.
 * Les noms sont générés à partir de listes : toute ressemblance avec une personne réelle est fortuite.
 * Tirage aléatoire fixe : la même commande donne toujours les mêmes données.
 * À lancer sur une base vide : php artisan migrate:fresh --seed
 */
class DemoSeeder extends Seeder
{
    private const NOMS = ['Mbarga', 'Ateba', 'Ngono', 'Essomba', 'Manga', 'Owona', 'Abena', 'Mballa', 'Onana', 'Etoundi',
        'Fouda', 'Messi', 'Nkodo', 'Tsala', 'Zang', 'Bilong', 'Ondoa', 'Amougou', 'Belinga', 'Ndongo'];
    private const PRENOMS_F = ['Jeanne', 'Marie', 'Brigitte', 'Hélène', 'Pauline', 'Cécile', 'Rose', 'Thérèse', 'Christine', 'Odile'];
    private const PRENOMS_M = ['Paul', 'Jean', 'Joseph', 'Martin', 'Emmanuel', 'Simon', 'Pierre', 'André', 'Luc', 'Barnabé'];
    private const NOMS_OUEST = ['Tchinda', 'Kamga', 'Fotso', 'Nguimfack', 'Tsague', 'Djoumessi'];

    public function run(): void
    {
        mt_srand(2027);
        Model::unguard();  // permet de fixer created_at pour avoir des dates réalistes
        DB::transaction(function () {
            $campagne = CampagneAgricole::where('libelle', '2026-B')->firstOrFail();
            $oba = Arrondissement::where('code', 'OBA')->firstOrFail();
            $dsc = Arrondissement::where('code', 'DSC')->firstOrFail();
            $cultures = Culture::pluck('id', 'code');

            // ---- Producteurs, affectations, parcelles, cultures
            $numero = 0;
            $producteursOba = [];
            foreach (User::where('role', Role::Agent)->with('villages')->orderBy('id')->get() as $agent) {
                $arr = $agent->arrondissement_id === $oba->id ? $oba : $dsc;
                foreach ($agent->villages as $village) {
                    $nb = $arr->is($oba) ? 6 : 3;
                    for ($i = 0; $i < $nb; $i++) {
                        $p = $this->producteur($arr, $village, $agent, ++$numero, $campagne, $cultures);
                        if ($arr->is($oba)) {
                            $producteursOba[] = $p;
                        }
                    }
                }
            }

            // 2 producteurs non assignés (leur agent est parti)
            $parti = User::create([
                'nom' => 'Owona', 'prenom' => 'Robert', 'telephone' => '+237699000399', 'role' => Role::Agent,
                'arrondissement_id' => $oba->id, 'actif' => false, 'password' => Str::random(32),
            ]);
            $village = $oba->villages()->orderBy('id')->first();
            for ($i = 0; $i < 2; $i++) {
                $p = $this->producteur($oba, $village, $parti, ++$numero, $campagne, $cultures);
                $p->update(['agent_id' => null]);
                $p->affectations()->whereNull('date_fin')->update(['date_fin' => now()->subDays(10), 'motif' => 'Départ de l\'agent Owona']);
            }

            // Un producteur avec un compte mobile (connexion par code SMS)
            $avecCompte = $producteursOba[0];
            $compte = User::create([
                'nom' => $avecCompte->nom, 'prenom' => $avecCompte->prenom, 'telephone' => $avecCompte->telephone,
                'role' => Role::Producteur, 'langue' => 'fr', 'actif' => true,
            ]);
            $avecCompte->update(['user_id' => $compte->id]);

            // ---- Dotations d'Obala pour la campagne
            $intrants = Intrant::all()->keyBy('code');
            foreach (['NPK-20-10-10' => 400, 'UREE-46' => 200, 'SEM-MAIS-CMS8704' => 1500, 'FONG-CUIVRE' => 800,
                'INSECT-CACAO' => 120, 'PLANT-CACAO-HYB' => 5000] as $code => $qte) {
                Dotation::create(['arrondissement_id' => $oba->id, 'campagne_agricole_id' => $campagne->id,
                    'intrant_id' => $intrants[$code]->id, 'quantite_allouee' => $qte]);
            }

            // ---- Bons d'intrants et paiements
            $scenarios = ['especes', 'especes', 'orange_money', 'orange_money', 'en_attente', 'remise', 'en_attente', 'annulee'];
            foreach ($scenarios as $k => $scenario) {
                $this->distribution($producteursOba[$k + 1], $campagne, $intrants, $scenario, $k + 1);
            }

            // ---- Signalements de maladies
            $cacao = $cultures['CACAO'];
            $pourriture = Maladie::where('nom_fr', 'Pourriture brune des cabosses')->firstOrFail();
            $sig = [
                ['nouveau', 2, null],          // récent
                ['nouveau', 72, null],         // plus de 48 h : la tâche d'escalade doit le remonter
                ['en_cours', 30, null],
                ['diagnostique', 120, $pourriture],
            ];
            foreach ($sig as $n => [$statut, $heures, $maladie]) {
                $p = $producteursOba[10 + $n];
                $parcelle = $p->parcelles()->first();
                $s = SignalementMaladie::create([
                    'code_suivi' => sprintf('SIG-2026-%06d', $n + 1), 'producteur_id' => $p->id,
                    'parcelle_id' => $parcelle->id, 'culture_id' => $cacao, 'saisi_par' => $p->agent_id,
                    'description' => 'Cabosses noires sur plusieurs pieds, surtout près du bas-fond.',
                    'latitude' => $parcelle->centroide_lat, 'longitude' => $parcelle->centroide_lng,
                    'statut' => $statut, 'created_at' => now()->subHours($heures), 'updated_at' => now()->subHours($heures),
                ]);
                if ($maladie) {
                    Diagnostic::create([
                        'signalement_maladie_id' => $s->id, 'agent_id' => $p->agent_id, 'maladie_id' => $maladie->id,
                        'gravite' => 'moyenne', 'diagnostique_at' => now()->subHours($heures - 20),
                        'recommandation' => 'Retirez et enterrez les cabosses atteintes chaque semaine, puis traitez au fongicide cuivrique.',
                    ]);
                }
            }

            // ---- Une campagne SMS terminée (conseil du délégué)
            $delegue = User::where('role', Role::Delegue)->where('arrondissement_id', $oba->id)->firstOrFail();
            $cibles = array_slice($producteursOba, 0, 12);
            $message = 'AgriConseil: saison des pluies. Retirez les cabosses pourries chaque semaine et traitez.';
            $camp = CampagneSms::create([
                'type' => 'conseil', 'origine' => 'delegue', 'titre' => 'Pourriture brune — rappel',
                'message_fr' => $message, 'message_en' => 'AgriConseil: rainy season. Remove rotten pods every week and spray.',
                'criteres' => ['arrondissement_ids' => [$oba->id], 'culture_ids' => [$cacao]],
                'arrondissement_id' => $oba->id, 'statut' => 'terminee', 'nb_destinataires' => count($cibles),
                'nb_segments' => 1, 'cout_estime_fcfa' => 25 * count($cibles), 'cree_par' => $delegue->id,
                'created_at' => now()->subDays(5),
            ]);
            foreach ($cibles as $n => $p) {
                $statut = $n === 11 ? 'echec' : ($n === 10 ? 'envoye' : 'delivre');
                SmsLog::create([
                    'campagne_sms_id' => $camp->id, 'producteur_id' => $p->id, 'telephone' => $p->telephone,
                    'langue' => $p->langue, 'contenu' => $message, 'nb_segments' => 1, 'statut' => $statut,
                    'fournisseur_message_id' => 'FAKE-'.Str::upper(Str::random(10)), 'tentatives' => $statut === 'echec' ? 3 : 1,
                    'erreur' => $statut === 'echec' ? 'Numéro injoignable' : null,
                    'envoye_at' => now()->subDays(5), 'delivre_at' => $statut === 'delivre' ? now()->subDays(5)->addMinutes(2) : null,
                ]);
            }
        });
        Model::reguard();
    }

    private function producteur(Arrondissement $arr, $village, User $agent, int $numero, CampagneAgricole $campagne, $cultures): Producteur
    {
        $femme = mt_rand(0, 99) < 42;
        $ouest = $arr->code === 'DSC';
        $nom = $ouest ? self::NOMS_OUEST[mt_rand(0, count(self::NOMS_OUEST) - 1)] : self::NOMS[mt_rand(0, count(self::NOMS) - 1)];
        $prenoms = $femme ? self::PRENOMS_F : self::PRENOMS_M;
        $creation = now()->subDays(mt_rand(20, 120));
        $orga = Organisation::where('village_id', $village->id)->first();

        $p = Producteur::create([
            'code_producteur' => sprintf('AGC-%s-2026-%05d', $arr->code, $numero),
            'agent_id' => $agent->id, 'village_id' => $village->id, 'organisation_id' => $orga?->id,
            'nom' => $nom, 'prenom' => $prenoms[mt_rand(0, count($prenoms) - 1)], 'sexe' => $femme ? 'F' : 'M',
            'annee_naissance' => mt_rand(1958, 2001),
            'telephone' => sprintf('+2376%d%07d', [5, 7, 9][mt_rand(0, 2)], mt_rand(1000000, 9999999)),
            'langue' => $ouest && mt_rand(0, 3) === 0 ? 'en' : 'fr',
            'point_repere' => 'Près de la chapelle de '.$village->nom,
            'latitude' => round($village->latitude + mt_rand(-80, 80) / 10000, 7),
            'longitude' => round($village->longitude + mt_rand(-80, 80) / 10000, 7),
            'consentement_at' => $creation, 'sms_actif' => mt_rand(0, 19) !== 0,
            'statut' => mt_rand(0, 4) === 0 ? 'brouillon' : 'valide',
            'created_at' => $creation, 'updated_at' => $creation,
        ]);
        Affectation::create(['producteur_id' => $p->id, 'agent_id' => $agent->id, 'affecte_par' => null,
            'date_debut' => $creation, 'motif' => 'Création de la fiche']);

        // 1 ou 2 parcelles, avec 1 ou 2 cultures
        $principales = $ouest ? ['MAIS', 'POMME_TERRE', 'HARICOT'] : ['CACAO', 'MAIS', 'MANIOC', 'ARACHIDE', 'PLANTAIN'];
        for ($j = 0, $n = mt_rand(1, 2); $j < $n; $j++) {
            $largeur = mt_rand(60, 180);
            $longueur = mt_rand(60, 200);
            $parcelle = $this->parcelle($p, $agent, $j === 0 ? 'Champ derrière la case' : 'Champ du bas-fond', $largeur, $longueur, $creation);
            $code = $principales[mt_rand(0, count($principales) - 1)];
            $ha = (float) $parcelle->superficie_ha;
            $part = mt_rand(0, 1) ? 1.0 : 0.6;
            $this->culture($parcelle, $cultures[$code], $campagne, round($ha * $part, 4), $code);
            if ($part < 1 && $code !== 'MANIOC') {
                $this->culture($parcelle, $cultures['MANIOC'], $campagne, round($ha * 0.4, 4), 'MANIOC');
            }
        }

        return $p;
    }

    /** Rectangle de $largeur × $longueur mètres autour du domicile (GeoJSON [lng, lat]). */
    private function parcelle(Producteur $p, User $agent, string $nom, int $largeur, int $longueur, $date): Parcelle
    {
        $lat = (float) $p->latitude + mt_rand(-30, 30) / 10000;
        $lng = (float) $p->longitude + mt_rand(-30, 30) / 10000;
        $dLat = $longueur / 2 / 111320;
        $dLng = $largeur / 2 / (111320 * cos(deg2rad($lat)));
        $coins = [[$lng - $dLng, $lat - $dLat], [$lng + $dLng, $lat - $dLat], [$lng + $dLng, $lat + $dLat], [$lng - $dLng, $lat + $dLat]];
        $anneau = array_map(fn ($c) => [round($c[0], 7), round($c[1], 7)], [...$coins, $coins[0]]);
        $ha = $largeur * $longueur / 10000;

        return Parcelle::create([
            'producteur_id' => $p->id, 'releve_par' => $agent->id, 'nom' => $nom,
            'polygone' => ['type' => 'Polygon', 'coordinates' => [$anneau]], 'nb_sommets' => 4,
            'superficie_ha' => round($ha, 4), 'superficie_mobile_ha' => round($ha * (1 + mt_rand(-4, 4) / 100), 4),
            'perimetre_m' => 2 * ($largeur + $longueur), 'precision_moyenne_m' => mt_rand(30, 90) / 10,
            'mode_releve' => mt_rand(0, 1) ? 'marche' : 'sommets', 'centroide_lat' => round($lat, 7), 'centroide_lng' => round($lng, 7),
            'releve_le' => $date, 'created_at' => $date, 'updated_at' => $date,
        ]);
    }

    private function culture(Parcelle $parcelle, int $cultureId, CampagneAgricole $campagne, float $ha, string $code): void
    {
        CultureParcelle::create([
            'parcelle_id' => $parcelle->id, 'culture_id' => $cultureId, 'campagne_agricole_id' => $campagne->id,
            'superficie_cultivee_ha' => $ha,
            'date_semis' => in_array($code, ['MAIS', 'ARACHIDE', 'HARICOT', 'POMME_TERRE'])
                ? $campagne->date_debut->copy()->addDays(mt_rand(10, 30)) : null,
            'variete' => $code === 'MAIS' ? 'CMS 8704' : null, 'statut' => 'en_cours',
        ]);
    }

    private function distribution(Producteur $p, CampagneAgricole $campagne, $intrants, string $scenario, int $n): void
    {
        $lignes = [['NPK-20-10-10', 2], ['SEM-MAIS-CMS8704', 10]];
        if ($n % 3 === 0) {
            $lignes[] = ['FONG-CUIVRE', 6];
        }
        $total = $quotePart = 0;
        foreach ($lignes as [$code, $q]) {
            $total += $q * $intrants[$code]->prix_unitaire_fcfa;
            $quotePart += $q * $intrants[$code]->prix_subventionne_fcfa;
        }
        $statut = match ($scenario) {
            'especes', 'orange_money' => 'payee',
            'remise' => 'remise',
            'annulee' => 'annulee',
            default => 'en_attente_paiement',
        };
        $d = Distribution::create([
            'numero' => sprintf('DIS-OBA-2026-%05d', $n), 'producteur_id' => $p->id, 'agent_id' => $p->agent_id,
            'campagne_agricole_id' => $campagne->id, 'montant_total_fcfa' => $total, 'quote_part_fcfa' => $quotePart,
            'statut' => $statut, 'remise_at' => $statut === 'remise' ? now()->subDays(2) : null,
        ]);
        foreach ($lignes as [$code, $q]) {
            DistributionIntrant::create([
                'distribution_id' => $d->id, 'intrant_id' => $intrants[$code]->id, 'quantite' => $q,
                'prix_unitaire_fcfa' => $intrants[$code]->prix_unitaire_fcfa,
                'prix_subventionne_fcfa' => $intrants[$code]->prix_subventionne_fcfa,
            ]);
        }

        $ref = fn () => 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        if ($scenario === 'especes' || $scenario === 'remise') {
            Paiement::create(['distribution_id' => $d->id, 'mode' => 'especes', 'montant_fcfa' => $quotePart,
                'reference_interne' => $ref(), 'numero_recu' => sprintf('REC-OBA-%06d', $n), 'statut' => 'reussi',
                'encaisse_par' => $p->agent_id, 'confirme_at' => now()->subDays(3)]);
        } elseif ($scenario === 'orange_money') {
            Paiement::create(['distribution_id' => $d->id, 'mode' => 'orange_money', 'agregateur' => 'notchpay',
                'telephone_payeur' => $p->telephone, 'montant_fcfa' => $quotePart, 'reference_interne' => $ref(),
                'reference_agregateur' => 'trx.'.Str::lower(Str::random(12)), 'statut' => 'reussi',
                'payload_webhook' => ['type' => 'payment.complete', 'demo' => true], 'confirme_at' => now()->subDay()]);
        } elseif ($n === 7) {
            // paiement Orange Money échoué (solde insuffisant), le bon reste à payer
            Paiement::create(['distribution_id' => $d->id, 'mode' => 'orange_money', 'agregateur' => 'notchpay',
                'telephone_payeur' => $p->telephone, 'montant_fcfa' => $quotePart, 'reference_interne' => $ref(),
                'reference_agregateur' => 'trx.'.Str::lower(Str::random(12)), 'statut' => 'echoue',
                'payload_webhook' => ['type' => 'payment.failed', 'demo' => true]]);
        }
    }
}
