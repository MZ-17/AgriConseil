<?php

namespace Tests\Feature\Policies;

use App\Models\CampagneSms;
use App\Models\Distribution;
use App\Models\Producteur;
use App\Models\SignalementMaladie;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ReferentielSeeder;
use Database\Seeders\UtilisateurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/** Qui peut faire quoi, sur quel objet : 200 (autorisé), 403 (pas le droit), 404 (hors périmètre). */
class PoliciesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $delegueOba;
    private User $delegueDsc;
    private User $agent1;
    private User $agent2;
    private User $agentDsc;
    private User $producteur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferentielSeeder::class, UtilisateurSeeder::class, DemoSeeder::class]);
        $t = fn ($tel) => User::where('telephone', $tel)->firstOrFail();
        $this->admin = $t('+237699000100');
        $this->delegueOba = $t('+237699000201');
        $this->delegueDsc = $t('+237699000202');
        $this->agent1 = $t('+237699000301');
        $this->agent2 = $t('+237699000302');
        $this->agentDsc = $t('+237699000304');
        $this->producteur = User::where('role', 'producteur')->firstOrFail();
    }

    /** 200, 403 ou 404 */
    private function code(User $u, string $action, mixed $args): int
    {
        $r = Gate::forUser($u)->inspect($action, $args);

        return $r->allowed() ? 200 : ($r->status() ?? 403);
    }

    public function test_voir_un_producteur_selon_le_role(): void
    {
        $p = Producteur::where('agent_id', $this->agent1->id)->firstOrFail();

        $this->assertSame(200, $this->code($this->admin, 'view', $p));
        $this->assertSame(200, $this->code($this->delegueOba, 'view', $p));
        $this->assertSame(404, $this->code($this->delegueDsc, 'view', $p));
        $this->assertSame(200, $this->code($this->agent1, 'view', $p));
        $this->assertSame(404, $this->code($this->agent2, 'view', $p));
        $this->assertSame(404, $this->code($this->producteur, 'view', Producteur::where('agent_id', $this->agent2->id)->firstOrFail()));
        $this->assertSame(200, $this->code($this->producteur, 'view', $this->producteur->producteur));
    }

    public function test_le_producteur_ne_modifie_pas_sa_fiche(): void
    {
        $this->assertSame(403, $this->code($this->producteur, 'update', $this->producteur->producteur));
        $this->assertSame(200, $this->code($this->agent1, 'update', $this->producteur->producteur));
    }

    public function test_reaffectation(): void
    {
        $p = Producteur::where('agent_id', $this->agent1->id)->firstOrFail();

        $this->assertSame(403, $this->code($this->agent1, 'reaffecter', [$p, $this->agent2]));
        $this->assertSame(200, $this->code($this->delegueOba, 'reaffecter', [$p, $this->agent2]));
        $this->assertSame(403, $this->code($this->delegueOba, 'reaffecter', [$p, $this->agentDsc]));   // autre arrondissement
        $this->assertSame(404, $this->code($this->delegueDsc, 'reaffecter', [$p, $this->agentDsc]));
    }

    public function test_paiement_et_encaissement_d_un_bon(): void
    {
        $aPayer = Distribution::where('statut', 'en_attente_paiement')->firstOrFail();
        $payee = Distribution::where('statut', 'payee')->firstOrFail();
        $agent = User::find($aPayer->agent_id);

        $this->assertSame(200, $this->code($agent, 'encaisser', $aPayer));
        $this->assertSame(403, $this->code($agent, 'encaisser', $payee));
        $this->assertSame(403, $this->code($this->delegueOba, 'encaisser', $aPayer));   // le délégué n'encaisse pas
        $this->assertSame(200, $this->code($agent, 'payer', $aPayer));
        $this->assertSame(403, $this->code($agent, 'annuler', $payee));
        $this->assertSame(200, $this->code(User::find($payee->agent_id), 'remettre', $payee));
    }

    public function test_diagnostic_par_l_agent_puis_par_le_delegue_apres_escalade(): void
    {
        $s = SignalementMaladie::where('statut', 'nouveau')->oldest('created_at')->firstOrFail();
        $agent = User::find($s->producteur->agent_id);

        $this->assertSame(200, $this->code($agent, 'diagnostiquer', $s));
        $this->assertSame(403, $this->code($this->delegueOba, 'diagnostiquer', $s));

        $s->update(['escalade_at' => now()]);
        $this->assertSame(200, $this->code($this->delegueOba, 'diagnostiquer', $s->fresh()));
        $this->assertSame(404, $this->code($this->delegueDsc, 'diagnostiquer', $s->fresh()));
    }

    public function test_un_signalement_diagnostique_ne_se_diagnostique_pas_deux_fois(): void
    {
        $s = SignalementMaladie::where('statut', 'diagnostique')->firstOrFail();
        $this->assertSame(403, $this->code(User::find($s->producteur->agent_id), 'diagnostiquer', $s));
    }

    public function test_gestion_des_comptes(): void
    {
        $this->assertSame(200, $this->code($this->delegueOba, 'update', $this->agent1));
        $this->assertSame(404, $this->code($this->delegueOba, 'update', $this->agentDsc));
        $this->assertSame(404, $this->code($this->delegueOba, 'update', $this->admin));
        $this->assertSame(200, $this->code($this->admin, 'update', $this->delegueOba));
        $this->assertSame(403, $this->code($this->admin, 'delete', $this->admin));
        $this->assertTrue(Gate::forUser($this->delegueOba)->allows('creerAgent', [User::class, $this->delegueOba->arrondissement_id]));
        $this->assertFalse(Gate::forUser($this->delegueOba)->allows('creerAgent', [User::class, $this->delegueDsc->arrondissement_id]));
        $this->assertFalse(Gate::forUser($this->delegueOba)->allows('create', User::class));
    }

    public function test_validation_des_campagnes_sms(): void
    {
        $c = CampagneSms::firstOrFail();
        $c->update(['statut' => 'en_attente_validation']);

        $this->assertSame(403, $this->code($this->delegueOba, 'valider', $c));
        $this->assertSame(404, $this->code($this->delegueDsc, 'valider', $c));
        $this->assertSame(200, $this->code($this->admin, 'valider', $c));
        $this->assertSame(200, $this->code($this->delegueOba, 'annuler', $c));   // il l'a créée
    }

    public function test_permissions_par_role(): void
    {
        $this->assertTrue(Gate::forUser($this->agent1)->allows('sms.conseil'));
        $this->assertFalse(Gate::forUser($this->delegueOba)->allows('sms.conseil'));
        $this->assertTrue(Gate::forUser($this->admin)->allows('referentiels.gerer'));
        $this->assertFalse(Gate::forUser($this->delegueOba)->allows('referentiels.gerer'));
        $this->assertTrue(Gate::forUser($this->producteur)->allows('distributions.payer'));
    }

    public function test_un_compte_desactive_n_a_plus_aucune_permission(): void
    {
        $this->agent1->update(['actif' => false]);
        $this->assertFalse(Gate::forUser($this->agent1->fresh())->allows('producteurs.voir'));
    }
}
