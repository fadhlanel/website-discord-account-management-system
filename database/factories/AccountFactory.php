<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $username = fake()->unique()->userName();

        return [
            'code' => 'ACC-'.strtoupper(Str::random(8)),
            'category' => 'discord',
            'discord_username' => $username,
            'email' => fake()->unique()->safeEmail(),
            'email_password' => 'mail-'.Str::random(10),
            'discord_password' => 'disc-'.Str::random(10),
            'account_type' => fake()->randomElement(['basic', 'nitro', 'aged', 'verified']),
            'account_created_at' => fake()->dateTimeBetween('-6 years', '-1 month'),
            'price' => fake()->randomElement([25000, 50000, 75000, 120000, 175000]),
            'status' => AccountStatus::Available,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function reserved(): static
    {
        return $this->state(['status' => AccountStatus::Reserved]);
    }

    public function sold(): static
    {
        return $this->state(['status' => AccountStatus::Sold]);
    }

    public function ofType(string $type): static
    {
        return $this->state(['account_type' => $type]);
    }

    public function freeFire(): static
    {
        return $this->state([
            'category' => 'free_fire',
            'discord_username' => null,
            'account_type' => 'Free Fire',
            'discord_password' => null,
            'bind_status' => 'inactive',
            'bind_mode' => null,
            'bind_email' => null,
            'bind_email_password' => null,
        ]);
    }
}
