<?php

namespace Database\Factories;

use App\Enums\CustomerSource;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->numerify('##########'),
            'discord_id' => fake()->unique()->numerify('##################'),
            'discord_username' => fake()->unique()->userName(),
            'source' => fake()->randomElement(CustomerSource::cases()),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function fromDiscord(): static
    {
        return $this->state(['source' => CustomerSource::Discord, 'phone' => null]);
    }

    public function fromWhatsapp(): static
    {
        return $this->state(['source' => CustomerSource::Whatsapp, 'discord_id' => null, 'discord_username' => null]);
    }
}
