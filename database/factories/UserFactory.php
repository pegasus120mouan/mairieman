<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $login = fake()->unique()->userName();

        return [
            'name' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'login' => $login,
            'email' => fake()->unique()->safeEmail(),
            'contact' => fake()->unique()->numerify('07########'),
            'matricule' => strtoupper(fake()->unique()->bothify('USR-####')),
            'role' => User::ROLE_AGENT,
            'email_verified_at' => now(),
            'password' => 'password',
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function caisse(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_CAISSE,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
