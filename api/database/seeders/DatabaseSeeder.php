<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * php artisan migrate:fresh --seed
 * Référentiels toujours ; comptes et données de démonstration seulement hors production.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;  // pas d'observateurs (journal, SMS) pendant le remplissage

    public function run(): void
    {
        $this->call(ReferentielSeeder::class);

        if (! app()->isProduction()) {
            $this->call([UtilisateurSeeder::class, DemoSeeder::class]);
        }
    }
}
