<?php

namespace Tests\Feature\Auth;

use App\Models\Appareil;
use App\Models\User;
use Database\Seeders\ReferentielSeeder;
use Database\Seeders\UtilisateurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConnexionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferentielSeeder::class, UtilisateurSeeder::class]);
    }

    private function appareil(?string $uuid = null): array
    {
        return ['uuid' => $uuid ?? (string) Str::uuid(), 'nom' => 'Tecno Spark 10', 'plateforme' => 'android', 'version_app' => '1.0.0'];
    }

    public function test_ping_repond(): void
    {
        $this->getJson('/api/v1/ping')->assertOk()->assertJsonPath('data.statut', 'ok');
    }

    public function test_connexion_mobile_d_un_agent_renvoie_jeton_appareil_et_perimetre(): void
    {
        $r = $this->postJson('/api/v1/auth/login', [
            'identifiant' => '699 00 03 01',   // numéro saisi sans indicatif : normalisé en +237699000301
            'password' => 'password',
            'appareil' => $this->appareil(),
        ]);

        $r->assertOk()
            ->assertJsonPath('data.user.role', 'agent')
            ->assertJsonPath('data.user.perimetre.arrondissement.code', 'OBA')
            ->assertJsonCount(2, 'data.user.perimetre.village_ids')
            ->assertJsonPath('data.appareil.plateforme', 'android')
            ->assertJsonMissingPath('data.user.id');
        $this->assertNotEmpty($r->json('data.token'));
        $this->assertContains('sms.conseil', $r->json('data.user.perimetre.permissions'));
        $this->assertNotNull(Appareil::first()->token_id);
        $this->assertDatabaseHas('journal_activites', ['action' => 'connexion']);
    }

    public function test_connexion_avec_l_email(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'identifiant' => 'ADMIN@agriconseil.test', 'password' => 'password', 'appareil' => $this->appareil(),
        ])->assertOk()->assertJsonPath('data.user.role', 'admin');
    }

    public function test_mauvais_mot_de_passe(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'identifiant' => '+237699000301', 'password' => 'faux', 'appareil' => $this->appareil(),
        ])->assertStatus(422)->assertJsonValidationErrors('identifiant');
    }

    public function test_message_en_anglais_avec_accept_language(): void
    {
        $this->withHeader('Accept-Language', 'en-GB,en;q=0.9')->postJson('/api/v1/auth/login', [
            'identifiant' => '+237699000301', 'password' => 'faux', 'appareil' => $this->appareil(),
        ])->assertStatus(422)->assertJsonPath('errors.identifiant.0', 'Incorrect login or password.');
    }

    public function test_compte_desactive(): void
    {
        User::where('telephone', '+237699000301')->update(['actif' => false]);
        $this->postJson('/api/v1/auth/login', [
            'identifiant' => '+237699000301', 'password' => 'password', 'appareil' => $this->appareil(),
        ])->assertForbidden()->assertJsonPath('message', 'Ce compte est désactivé.');
    }

    public function test_client_sans_appareil_ni_session_est_refuse(): void
    {
        $this->postJson('/api/v1/auth/login', ['identifiant' => '+237699000301', 'password' => 'password'])
            ->assertStatus(422)->assertJsonValidationErrors('appareil');
    }

    public function test_connexion_web_par_cookie_de_session(): void
    {
        $r = $this->withHeader('Origin', 'http://localhost')->withHeader('Referer', 'http://localhost/')
            ->postJson('/api/v1/auth/login', ['identifiant' => 'delegue.obala@agriconseil.test', 'password' => 'password']);

        $r->assertOk()->assertJsonPath('data.token', null)->assertJsonPath('data.user.role', 'delegue');
        $this->assertAuthenticatedAs(User::where('email', 'delegue.obala@agriconseil.test')->first(), 'web');
    }

    public function test_six_essais_par_minute_donnent_429(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['identifiant' => '+237699000302', 'password' => 'faux', 'appareil' => $this->appareil()]);
        }
        $this->postJson('/api/v1/auth/login', ['identifiant' => '+237699000302', 'password' => 'faux', 'appareil' => $this->appareil()])
            ->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_route_protegee_sans_jeton(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('message', 'Non authentifié.');
    }

    public function test_me_puis_deconnexion(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'identifiant' => '+237699000100', 'password' => 'password', 'appareil' => $this->appareil(),
        ])->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()->assertJsonPath('data.role', 'admin')->assertJsonPath('data.perimetre.arrondissement', null);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_se_reconnecter_avec_le_meme_telephone_remplace_le_jeton(): void
    {
        $appareil = $this->appareil();
        foreach ([1, 2] as $_) {
            $this->postJson('/api/v1/auth/login', ['identifiant' => '+237699000301', 'password' => 'password', 'appareil' => $appareil])->assertOk();
        }
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseCount('appareils', 1);
    }

    public function test_le_producteur_ne_peut_pas_se_connecter_par_mot_de_passe(): void
    {
        User::create(['nom' => 'Mbarga', 'telephone' => '+237677000001', 'role' => 'producteur', 'password' => 'password']);
        $this->postJson('/api/v1/auth/login', ['identifiant' => '+237677000001', 'password' => 'password', 'appareil' => $this->appareil()])
            ->assertStatus(422);
    }
}
