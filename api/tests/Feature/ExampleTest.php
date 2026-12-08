<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_ping_returns_the_api_contract(): void
    {
        $response = $this->getJson('/api/v1/ping');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'statut',
                    'application',
                    'version',
                    'heure_serveur',
                ],
            ])
            ->assertJsonPath('data.statut', 'ok')
            ->assertJsonPath('data.application', config('app.name').' API')
            ->assertJsonPath('data.version', '1.0.0');

        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?Z$/',
            $response->json('data.heure_serveur'),
        );
    }
}
