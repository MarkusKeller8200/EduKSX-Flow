<?php

namespace Database\Factories;

use App\Models\User;
use EduKSX\Core\Auth\Totp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<User> Erfundene Konten, nur für Tests. */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return ['name' => 'Test Person', 'email' => Str::lower(Str::random(12)).'@schule.example', 'password' => 'nur-fuer-tests-passwort', 'role' => 'editor', 'functions' => ['SV']];
    }

    public function role(string $role): static
    {
        return $this->state(['role' => $role]);
    }

    /** @param  list<string>  $functions */
    public function functions(array $functions): static
    {
        return $this->state(['functions' => $functions]);
    }

    public function withTwoFactor(): static
    {
        return $this->state(fn (): array => ['two_factor_secret' => Totp::secret(), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => []]);
    }
}
