<?php

namespace Tests\Feature\Auth;

use App\Contracts\SmsGateway;
use App\Models\CodeVerification;
use App\Models\Producteur;
use App\Models\SmsLog;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ReferentielSeeder;
use Database\Seeders\UtilisateurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CodeSmsTest extends TestCase
{
    use RefreshDatabase;

    private User $compte;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferentielSeeder::class, UtilisateurSeeder::class, DemoSeeder::class]);
        $this->compte = User::where('role', 'producteur')->firstOrFail();
    }

    private function appareil(): array
    {
        return ['uuid' => (string) Str::uuid(), 'nom' => 'Itel A70', 'plateforme' => 'android'];
    }

    /** Le dernier code « envoyé » par le pilote SMS fake. */
    private function codeRecu(string $tel): string
    {
        preg_match('/\b(\d{6})\b/', app(SmsGateway::class)->dernierPour($tel), $m);

        return $m[1];
    }

    public function test_demande_puis_verification_du_code(): void
    {
        $tel = $this->compte->telephone;
        $this->postJson('/api/v1/auth/code', ['telephone' => $tel])->assertStatus(202);

        $this->assertDatabaseCount('codes_verification', 1);
        $log = SmsLog::whereNull('campagne_sms_id')->latest('id')->first();
        $this->assertStringContainsString('••••••', $log->contenu);    // jamais le code en clair dans les journaux
        $this->assertStringNotContainsString($this->codeRecu($tel), $log->contenu);

        $r = $this->postJson('/api/v1/auth/code/verifier', ['telephone' => $tel, 'code' => $this->codeRecu($tel), 'appareil' => $this->appareil()]);
        $r->assertOk()->assertJsonPath('data.user.role', 'producteur')
            ->assertJsonPath('data.user.perimetre.producteur_uuid', $this->compte->producteur->uuid);
        $this->assertNotEmpty($r->json('data.token'));
    }

    public function test_mauvais_code(): void
    {
        $tel = $this->compte->telephone;
        $this->postJson('/api/v1/auth/code', ['telephone' => $tel]);
        $this->postJson('/api/v1/auth/code/verifier', ['telephone' => $tel, 'code' => '000000', 'appareil' => $this->appareil()])
            ->assertStatus(422)->assertJsonValidationErrors('code');
        $this->assertSame(1, CodeVerification::first()->tentatives);
    }

    public function test_apres_cinq_erreurs_le_code_est_annule(): void
    {
        $tel = $this->compte->telephone;
        $this->postJson('/api/v1/auth/code', ['telephone' => $tel]);
        $bon = $this->codeRecu($tel);
        $faux = $bon === '111111' ? '222222' : '111111';
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/code/verifier', ['telephone' => $tel, 'code' => $faux, 'appareil' => $this->appareil()]);
        }
        $this->postJson('/api/v1/auth/code/verifier', ['telephone' => $tel, 'code' => $bon, 'appareil' => $this->appareil()])
            ->assertStatus(422);
    }

    public function test_code_expire_apres_dix_minutes(): void
    {
        $tel = $this->compte->telephone;
        $this->postJson('/api/v1/auth/code', ['telephone' => $tel]);
        $code = $this->codeRecu($tel);
        $this->travel(11)->minutes();
        $this->postJson('/api/v1/auth/code/verifier', ['telephone' => $tel, 'code' => $code, 'appareil' => $this->appareil()])
            ->assertStatus(422);
    }

    public function test_numero_inconnu_meme_reponse_sans_envoi(): void
    {
        $this->postJson('/api/v1/auth/code', ['telephone' => '+237650000999'])->assertStatus(202);
        $this->assertDatabaseCount('codes_verification', 0);
    }

    public function test_un_agent_ne_recoit_pas_de_code_de_connexion(): void
    {
        $this->postJson('/api/v1/auth/code', ['telephone' => '+237699000301'])->assertStatus(202);
        $this->assertDatabaseCount('codes_verification', 0);
    }

    public function test_numero_mal_forme(): void
    {
        $this->postJson('/api/v1/auth/code', ['telephone' => '0612345678'])->assertStatus(422)->assertJsonValidationErrors('telephone');
    }

    public function test_compte_cree_a_la_premiere_connexion_depuis_une_fiche_validee(): void
    {
        $fiche = Producteur::whereNull('user_id')->where('statut', 'valide')->get()
            ->first(fn ($p) => Producteur::where('telephone', $p->telephone)->count() === 1);
        $avant = User::where('role', 'producteur')->count();

        $this->postJson('/api/v1/auth/code', ['telephone' => $fiche->telephone])->assertStatus(202);
        $this->postJson('/api/v1/auth/code/verifier', [
            'telephone' => $fiche->telephone, 'code' => $this->codeRecu($fiche->telephone), 'appareil' => $this->appareil(),
        ])->assertOk()->assertJsonPath('data.user.perimetre.producteur_uuid', $fiche->uuid);

        $this->assertSame($avant + 1, User::where('role', 'producteur')->count());
        $this->assertNotNull($fiche->fresh()->user_id);
    }

    public function test_trois_demandes_par_heure_au_plus(): void
    {
        $tel = $this->compte->telephone;
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/auth/code', ['telephone' => $tel])->assertStatus(202);
        }
        $this->postJson('/api/v1/auth/code', ['telephone' => $tel])->assertStatus(429);
    }
}
