<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ResetUserPassword extends Command
{
    protected $signature = 'travelhub:reset-password
        {email : Registered user email address}
        {--password= : New password (omit to be prompted securely)}';

    protected $description = 'Reset a user password from the server console (when email delivery is unavailable)';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("No user found with email {$email}.");

            return self::FAILURE;
        }

        $password = $this->option('password');

        if (! $password) {
            if (! $this->input->isInteractive()) {
                $this->error('Provide --password=... or run this command in an interactive terminal.');

                return self::FAILURE;
            }

            $password = (string) $this->secret('New password (minimum 8 characters)');
            $confirmation = (string) $this->secret('Confirm new password');

            if ($password !== $confirmation) {
                $this->error('Passwords do not match.');

                return self::FAILURE;
            }
        }

        if (strlen((string) $password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user->password = (string) $password;
        $user->setRememberToken(Str::random(60));
        $user->save();

        $this->info("Password updated for {$user->email}.");

        return self::SUCCESS;
    }
}
