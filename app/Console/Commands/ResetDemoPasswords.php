<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Resets ONLY demo accounts (emails ending in .test) — on request.
 * Refused in production unless --force is given and a strong password is supplied.
 */
class ResetDemoPasswords extends Command
{
    protected $signature = 'erp:demo:reset-passwords {--password= : New password (prompted if omitted)} {--force : Allow in production}';

    protected $description = 'Reset the passwords of demo accounts (*.test) only';

    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Refused in production. Re-run with --force if you really intend to reset demo accounts.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('New password for demo accounts');
        if (! is_string($password) || strlen($password) < 10 || ! preg_match('/[A-Za-z]/', $password) || ! preg_match('/\d/', $password)) {
            $this->error('Password must be at least 10 characters with letters and digits.');

            return self::FAILURE;
        }

        $users = User::query()->where('email', 'like', '%.test')->get();
        foreach ($users as $user) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        }

        $this->info($users->count().' demo account(s) updated. Non-demo accounts were not touched.');

        return self::SUCCESS;
    }
}
