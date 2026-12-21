<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'guild:admin
        {email? : Administrator email address}
        {--name= : Display name}
        {--password= : Password (omit to generate a secure random one)}';

    protected $description = 'Create or promote an administrator account for GUILD//OPS';

    public function handle(): int
    {
        $email = $this->argument('email') ?? $this->ask('Administrator email');
        $name = $this->option('name') ?: $this->ask('Display name', 'Administrator');
        $password = $this->option('password');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please provide a valid email address.');

            return self::FAILURE;
        }

        $generated = false;

        if (! $password) {
            $password = Str::password(20, symbols: false);
            $generated = true;
        }

        if (strlen($password) < 10) {
            $this->error('Password must be at least 10 characters long.');

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->password = Hash::make($password);
        $user->is_admin = true;
        $user->email_verified_at ??= now();
        $user->save();

        $this->info("Administrator ready: {$user->email}");

        if ($generated) {
            $this->warn("Generated password (shown once): {$password}");
        }

        return self::SUCCESS;
    }
}
