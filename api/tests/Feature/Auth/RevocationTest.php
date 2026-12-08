<?php

namespace Tests\Feature\Auth;

use App\Models\Appareil;
use App\Models\User;
use Database\Seeders\ReferentielSeeder;
use Database\Seeders\UtilisateurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RevocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ReferentielSeeder::class, UtilisateurSeeder::class]);
    }

    private function connecter(string $tel): string
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/v1/auth/login', [
            'identifiant' => $tel, 'password' => 'password',
            'appareil' => ['uuid' => (string) Str::uuid(), 'nom' => 'Tecno Spark 10', 'plateforme' => 'android'],
        ])->json('data.token');
    }

    private function appareilDe(string $tel): Appareil
    {
        return Appareil::whereHas('user', fn ($q) => $q->where('telephone', $tel))->latest('id')->firstOrFail();
    }

    public function test_le_delegue_revoque_le_telephone_d_un_de_ses_agents(): void
    {
        $agent = $this->connecter('+237699000301');
        $delegue = $this->connecter('+237699000201');
        $uuid = $this->appareilDe('+237699000301')->uuid;

        $this->app['auth']->forgetGuards();
        $this->withToken($delegue)->deleteJson("/api/v1/appareils/{$uuid}")->assertNoContent();

        $this->app['auth']->forgetGuards();
        $this->withToken($agent)->getJson('/api/v1/auth/me')
            ->assertUnauthorized()->assertJsonPath('code', 'SESSION_REVOQUEE');
        $this->app['auth']->forgetGuards();
        $this->withToken($agent)->getJson('/api/v1/auth/me')->assertUnauthorized();   // jeton supprimé
        $this->assertDatabaseHas('journal_activites', ['action' => 'revocation']);
    }

    public function test_un_delegue_d_un_autre_arrondissement_ne_voit_pas_l_appareil(): void
    {
        $this->connecter('+237699000301');
        $dschang = $this->connecter('+237699000202');
        $this->app['auth']->forgetGuards();
        $this->withToken($dschang)->deleteJson('/api/v1/appareils/'.$this->appareilDe('+237699000301')->uuid)->assertNotFound();
    }

    public function test_un_agent_ne_peut_pas_revoquer_le_telephone_d_un_autre(): void
    {
        $this->connecter('+237699000302');
        $agent = $this->connecter('+237699000301');
        $this->app['auth']->forgetGuards();
        $this->withToken($agent)->deleteJson('/api/v1/appareils/'.$this->appareilDe('+237699000302')->uuid)->assertNotFound();
    }

    public function test_liste_des_appareils_selon_le_role(): void
    {
        $this->connecter('+237699000301');
        $this->connecter('+237699000304');   // agent de Dschang
        $delegue = $this->connecter('+237699000201');
        $this->app['auth']->forgetGuards();

        $r = $this->withToken($delegue)->getJson('/api/v1/appareils')->assertOk();
        $this->assertSame(['+237699000301'], collect($r->json('data'))->pluck('user.telephone')->all());
    }

    public function test_compte_desactive_pendant_la_session(): void
    {
        $agent = $this->connecter('+237699000303');
        User::where('telephone', '+237699000303')->update(['actif' => false]);
        $this->app['auth']->forgetGuards();
        $this->withToken($agent)->getJson('/api/v1/auth/me')->assertForbidden();
    }

    public function test_enregistrer_le_jeton_de_notification(): void
    {
        $agent = $this->connecter('+237699000301');
        $uuid = $this->appareilDe('+237699000301')->uuid;
        $this->app['auth']->forgetGuards();
        $this->withToken($agent)->postJson('/api/v1/appareils/fcm-token', ['appareil_uuid' => $uuid, 'fcm_token' => 'fcm-abc'])->assertNoContent();
        $this->assertSame('fcm-abc', Appareil::where('uuid', $uuid)->value('fcm_token'));
    }
}
