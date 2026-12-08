<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Remplace la fabrique par défaut de Laravel (colonnes name/email) : utilisée par les tests.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'telephone' => '+2376'.fake()->unique()->numerify('9#######'),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Agent,
            'langue' => 'fr',
            'actif' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin]);
    }

    public function delegue(int $arrondissementId): static
    {
        return $this->state(fn () => ['role' => Role::Delegue, 'arrondissement_id' => $arrondissementId]);
    }

    public function agent(int $arrondissementId): static
    {
        return $this->state(fn () => ['role' => Role::Agent, 'arrondissement_id' => $arrondissementId]);
    }

    public function producteur(): static
    {
        return $this->state(fn () => ['role' => Role::Producteur, 'password' => null, 'email' => null]);
    }
}
