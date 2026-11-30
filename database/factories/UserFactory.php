<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Factory for the approved `User` table (no remember_token / email_verified_at columns).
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
            'university_id' => strtoupper(fake()->unique()->bothify('CB2####')),
            'full_name' => fake()->name(),
            'email' => fake()->unique()->userName().'@adab.umpsa.edu.my',
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_STUDENT,
            'phone_number' => fake()->numerify('01#-#######'),
            'academic_program' => 'Bachelor of Computer Science (Software Engineering)',
            'study_level' => 'Year 2',
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => fake()->numerify('01#-#######'),
            'account_status' => User::STATUS_APPROVED,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['account_status' => User::STATUS_PENDING]);
    }

    public function staff(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_LAB_TECHNICAL_STAFF,
            'academic_program' => null,
            'study_level' => null,
        ]);
    }

    public function administrator(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_SYSTEM_ADMINISTRATOR,
            'academic_program' => null,
            'study_level' => null,
        ]);
    }
}
