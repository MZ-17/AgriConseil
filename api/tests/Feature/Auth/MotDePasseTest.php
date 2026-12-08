<?php

namespace Tests\Feature\Auth;

use App\Contracts\SmsGateway;
use App\Models\User;
use Database\Seeders\ReferentielSeeder;
use Database\Seeders\UtilisateurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MotDePasseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferentielSeeder::class, UtilisateurSeeder::class]);
    }

    private function connecter(string $id, string $mdp = 'password'): ?string
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/v1/auth/login', [
            'identifiant' => $id, 'password' => $mdp,
            'appareil' => ['uuid' => (string) Str::uuid(), 'nom' => 'Samsung A15', 'plateforme' => 'android'],
        ])->json('data.token');
    }

    public function test_mot_de_passe_oublie_par_email_code_envoye_par_sms(): void
    {
        $ancien = $this->connecter('+237699000201');
        $this->postJson('/api/v1/auth/mot-de-passe-oublie', ['identifiant' => 'delegue.obala@agriconseil.test'])->assertStatus(202);
        preg_match('/\b(\d{6})\b/', app(SmsGateway::class)->dernierPour('+237699000201'), $m);

        $this->postJson('/api/v1/auth/mot-de-passe/reinitialiser', [
            'identifiant' => 'delegue.obala@agriconseil.test', 'code' => $m[1],
            'password' => 'NouveauMdp2027', 'password_confirmation' => 'NouveauMdp2027',
        ])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);   // les anciennes sessions sont fermées
        $this->app['auth']->forgetGuards();
        $this->withToken($ancien)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->assertNotNull($this->connecter('+237699000201', 'NouveauMdp2027'));
    }

    public function test_reinitialiser_avec_un_mauvais_code(): void
    {
        $this->postJson('/api/v1/auth/mot-de-passe-oublie', ['identifiant' => '+237699000201']);
        $this->postJson('/api/v1/auth/mot-de-passe/reinitialiser', [
            'identifiant' => '+237699000201', 'code' => '123456', 'password' => 'NouveauMdp2027', 'password_confirmation' => 'NouveauMdp2027',
        ])->assertStatus(422)->assertJsonValidationErrors('code');
    }

    public function test_changer_son_mot_de_passe(): void
    {
        $autre = $this->connecter('+237699000301');
        $courant = $this->connecter('+237699000301');
        $this->app['auth']->forgetGuards();

        $this->withToken($courant)->putJson('/api/v1/auth/me/mot-de-passe', [
            'mot_de_passe_actuel' => 'faux', 'password' => 'NouveauMdp2027', 'password_confirmation' => 'NouveauMdp2027',
        ])->assertStatus(422)->assertJsonValidationErrors('mot_de_passe_actuel');

        $this->withToken($courant)->putJson('/api/v1/auth/me/mot-de-passe', [
            'mot_de_passe_actuel' => 'password', 'password' => 'NouveauMdp2027', 'password_confirmation' => 'NouveauMdp2027',
        ])->assertNoContent();

        $this->app['auth']->forgetGuards();
        $this->withToken($autre)->getJson('/api/v1/auth/me')->assertUnauthorized();   // autre téléphone déconnecté
        $this->app['auth']->forgetGuards();
        $this->withToken($courant)->getJson('/api/v1/auth/me')->assertOk();            // session en cours gardée
    }

    public function test_mot_de_passe_trop_faible(): void
    {
        $t = $this->connecter('+237699000301');
        $this->withToken($t)->putJson('/api/v1/auth/me/mot-de-passe', [
            'mot_de_passe_actuel' => 'password', 'password' => 'court', 'password_confirmation' => 'court',
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_modifier_sa_langue(): void
    {
        $t = $this->connecter('+237699000301');
        $this->withToken($t)->patchJson('/api/v1/auth/me', ['langue' => 'en'])->assertOk()->assertJsonPath('data.langue', 'en');
        $this->assertSame('en', User::where('telephone', '+237699000301')->first()->langue->value);
    }
}
