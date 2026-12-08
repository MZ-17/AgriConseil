<?php

/*
 * Territoire de démonstration : 3 régions, 6 départements, 12 arrondissements, 32 villages.
 * Zones agroécologiques du Cameroun (découpage IRAD en 5 zones).
 * Coordonnées approximatives (chef-lieu). Les villages sont des données de démonstration :
 * à compléter avec la liste officielle de chaque arrondissement avant une vraie utilisation.
 */

return [
    'zones' => [
        ['code' => 'ZAE1', 'nom_fr' => 'Zone soudano-sahélienne', 'nom_en' => 'Sudano-Sahelian zone',
            'description' => 'Extrême-Nord et Nord : une saison des pluies, de juin à septembre.'],
        ['code' => 'ZAE2', 'nom_fr' => 'Hautes savanes guinéennes', 'nom_en' => 'High Guinea savannah',
            'description' => 'Adamaoua : une saison des pluies, d\'avril à octobre.'],
        ['code' => 'ZAE3', 'nom_fr' => 'Hauts plateaux de l\'Ouest', 'nom_en' => 'Western highlands',
            'description' => 'Ouest et Nord-Ouest : altitude, une longue saison des pluies.'],
        ['code' => 'ZAE4', 'nom_fr' => 'Forêt humide à pluviométrie monomodale', 'nom_en' => 'Humid forest, monomodal rainfall',
            'description' => 'Littoral et Sud-Ouest : pluies abondantes, une saison.'],
        ['code' => 'ZAE5', 'nom_fr' => 'Forêt humide à pluviométrie bimodale', 'nom_en' => 'Humid forest, bimodal rainfall',
            'description' => 'Centre, Sud et Est : deux saisons des pluies (mars-juin et août-novembre).'],
    ],

    // région → départements → arrondissements [code, nom, zone, lat, lng, villages]
    'regions' => [
        ['code' => 'CE', 'nom' => 'Centre', 'departements' => [
            ['nom' => 'Lekié', 'arrondissements' => [
                ['OBA', 'Obala', 'ZAE5', 4.1667, 11.5333, ['Nkol-Nguet', 'Ebometendé', 'Nkolpoblo', 'Mbassa', 'Ekoum-Doum', 'Nkolmeyos']],
                ['MON', 'Monatélé', 'ZAE5', 4.2667, 11.2000, ['Mbamkomo', 'Nkolbisson-Lekié', 'Ekabita']],
                ['SAA', 'Sa\'a', 'ZAE5', 4.3667, 11.4500, ['Nkolessong', 'Ndzong-Melen', 'Elig-Essomballa']],
                ['OKO', 'Okola', 'ZAE5', 4.0167, 11.3833, ['Efok', 'Nkolmekok', 'Lobo']],
                ['EVO', 'Evodoula', 'ZAE5', 4.0833, 11.2000, ['Nkolmelen', 'Ebanga']],
            ]],
            ['nom' => 'Mefou-et-Afamba', 'arrondissements' => [
                ['SOA', 'Soa', 'ZAE5', 3.9833, 11.6000, ['Ebogo-Soa', 'Nkolfoulou']],
                ['MFO', 'Mfou', 'ZAE5', 3.7167, 11.6333, ['Nkolnda', 'Ekali']],
            ]],
        ]],
        ['code' => 'OU', 'nom' => 'Ouest', 'departements' => [
            ['nom' => 'Menoua', 'arrondissements' => [
                ['DSC', 'Dschang', 'ZAE3', 5.4500, 10.0500, ['Foréké-Dschang', 'Foto', 'Keleng']],
            ]],
            ['nom' => 'Mifi', 'arrondissements' => [
                ['BAF', 'Bafoussam 1er', 'ZAE3', 5.4778, 10.4176, ['Tamdja', 'Kouogouo']],
            ]],
            ['nom' => 'Bamboutos', 'arrondissements' => [
                ['MBO', 'Mbouda', 'ZAE3', 5.6264, 10.2542, ['Bamessingue', 'Bamenkombo']],
            ]],
        ]],
        ['code' => 'LT', 'nom' => 'Littoral', 'departements' => [
            ['nom' => 'Moungo', 'arrondissements' => [
                ['PEN', 'Penja', 'ZAE4', 4.6333, 9.6833, ['Mbouroukou', 'Loum-Chantiers']],
                ['MBA', 'Mbanga', 'ZAE4', 4.5000, 9.5667, ['Mbanga-Pongo', 'Kotto']],
            ]],
        ]],
    ],

    'organisations' => [
        ['village' => 'Nkol-Nguet', 'nom' => 'GIC Espoir de Nkol-Nguet', 'type' => 'gic'],
        ['village' => 'Ebometendé', 'nom' => 'GIC Les Cacaoculteurs d\'Ebometendé', 'type' => 'gic'],
        ['village' => 'Mbassa', 'nom' => 'Coopérative des producteurs de Mbassa', 'type' => 'cooperative'],
        ['village' => 'Nkolpoblo', 'nom' => 'Association des femmes rurales de Nkolpoblo', 'type' => 'association'],
    ],
];
