<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestMail extends Command
{
    protected $signature = 'travelhub:test-mail {email : Recipient email address}';

    protected $description = 'Send a test email using the configured production mail settings';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email address.');

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $host = (string) config('mail.mailers.smtp.host');
        $port = config('mail.mailers.smtp.port');
        $from = (string) config('mail.from.address');
        $detail = $mailer === 'smtp' ? " ({$host}:{$port})" : '';

        $this->info("Mailer: {$mailer}{$detail} | From: {$from}");

        try {
            Mail::raw(
                'TravelHub test email from '.config('app.url').' at '.now()->toDateTimeString(),
                function ($message) use ($email) {
                    $message->to($email)->subject('TravelHub mail test');
                }
            );

            $this->info("Test email sent to {$email}. Check inbox and spam.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Mail failed: '.$e->getMessage());
            $this->line('Check MAIL_* in .env (Gmail requires a 16-character App Password), then run: php artisan optimize:clear && php artisan config:cache');

            return self::FAILURE;
        }
    }
}
