<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name'            => fake()->name(),
            'operator_number' => (string) fake()->unique()->numerify('####'),
            'password'        => static::$password ??= Hash::make('ext123'),
            'role'            => 'operator',
            'position'        => 'Operator',
            'department'      => 'Extrusion 1',
            'date_joined'     => null,
            'is_active'       => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn(array $attributes) => [
            'role'       => 'admin',
            'position'   => 'Engineer',
            'department' => 'Engineering',
        ]);
    }
}
