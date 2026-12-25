<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\AccountScreenshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountScreenshot>
 */
class AccountScreenshotFactory extends Factory
{
    protected $model = AccountScreenshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'path' => 'account-screenshots/'.fake()->uuid().'.png',
            'original_name' => fake()->word().'.png',
        ];
    }
}
