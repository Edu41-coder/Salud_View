<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'usuario' => fake()->unique()->userName(),
            'email' => null,
            'centro_id' => null,
            'password' => static::$password ??= Hash::make('password'),
            'activo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Usuario de un centro con un rol (los roles deben existir: RolesSeeder).
     */
    public function conRol(Rol $rol, ?Centro $centro = null): static
    {
        return $this
            ->state(fn () => ['centro_id' => $rol === Rol::AdminCentral ? null : ($centro?->id ?? Centro::factory())])
            ->afterCreating(fn (User $user) => $user->assignRole($rol->value));
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}
