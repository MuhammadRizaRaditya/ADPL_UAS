<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'nik' => fake()->unique()->numerify('EMP-####'),
            'password' => static::$password ??= Hash::make(Str::random(32)),
            'role' => User::ROLE_KARYAWAN,
            'aktif' => true,
        ];
    }
}
