<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Arrondissement;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;

/**
 * Comptes de démonstration. Mot de passe commun : SEED_PASSWORD dans le .env (« password » par défaut).
 * À ne jamais lancer en production.
 *
 * Connexion web ou mobile avec le téléphone (ou l'e-mail) :
 *   admin     +237699000100  admin@agriconseil.test
 *   délégué   +237699000201  Obala      |  +237699000202  Dschang
 *   agents    +237699000301 / 302 / 303 Obala  |  +237699000304  Dschang
 */
class UtilisateurSeeder extends Seeder
{
    public function run(): void
    {
        $mdp = env('SEED_PASSWORD', 'password');
        $oba = Arrondissement::where('code', 'OBA')->firstOrFail();
        $dsc = Arrondissement::where('code', 'DSC')->firstOrFail();

        $admin = $this->compte('+237699000100', [
            'nom' => 'Ekotto', 'prenom' => 'Sylvie', 'email' => 'admin@agriconseil.test',
            'role' => Role::Admin, 'password' => $mdp,
        ]);

        $delegueOba = $this->compte('+237699000201', [
            'nom' => 'Atangana', 'prenom' => 'Joseph', 'email' => 'delegue.obala@agriconseil.test',
            'role' => Role::Delegue, 'arrondissement_id' => $oba->id, 'cree_par' => $admin->id, 'password' => $mdp,
        ]);
        $delegueDsc = $this->compte('+237699000202', [
            'nom' => 'Tchinda', 'prenom' => 'Pauline', 'email' => 'delegue.dschang@agriconseil.test',
            'role' => Role::Delegue, 'arrondissement_id' => $dsc->id, 'cree_par' => $admin->id, 'password' => $mdp,
        ]);

        // Agents d'Obala : les 6 villages répartis entre 3 agents
        $villagesOba = Village::where('arrondissement_id', $oba->id)->orderBy('id')->pluck('id')->all();
        $agents = [
            ['+237699000301', 'Ndzana', 'Martin', array_slice($villagesOba, 0, 2)],
            ['+237699000302', 'Ngono', 'Cécile', array_slice($villagesOba, 2, 2)],
            ['+237699000303', 'Essomba', 'Paul', array_slice($villagesOba, 4, 2)],
        ];
        foreach ($agents as [$tel, $nom, $prenom, $villages]) {
            $agent = $this->compte($tel, [
                'nom' => $nom, 'prenom' => $prenom, 'role' => Role::Agent, 'arrondissement_id' => $oba->id,
                'cree_par' => $delegueOba->id, 'password' => $mdp,
            ]);
            $agent->villages()->sync($villages);
        }

        $agentDsc = $this->compte('+237699000304', [
            'nom' => 'Fotso', 'prenom' => 'Hervé', 'role' => Role::Agent, 'arrondissement_id' => $dsc->id,
            'cree_par' => $delegueDsc->id, 'password' => $mdp,
        ]);
        $agentDsc->villages()->sync(Village::where('arrondissement_id', $dsc->id)->pluck('id')->all());
    }

    private function compte(string $telephone, array $attributs): User
    {
        return User::updateOrCreate(['telephone' => $telephone], $attributs + ['langue' => 'fr', 'actif' => true]);
    }
}
