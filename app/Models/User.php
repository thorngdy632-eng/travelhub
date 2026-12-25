<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\VerifyEmailWithCode;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_LOCAL = 'local';

    public const ROLE_TRAVELER = 'traveler';

    /** @var array<string, string> */
    public const ROLE_LABELS = [
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_LOCAL => 'Local person',
        self::ROLE_TRAVELER => 'Traveler',
    ];

    /** Roles a visitor may pick when creating an account (never admin). */
    public const REGISTERABLE_ROLES = [self::ROLE_LOCAL, self::ROLE_TRAVELER];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'email_verification_code',
        'email_verification_code_expires_at',
    ];

    /** Set to true when the SMTP/mail transport failed while sending a verification email. */
    public bool $verificationMailFailed = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_verification_code_expires_at' => 'datetime',
            'password' => 'hashed',
            'latitude' => 'float',
            'longitude' => 'float',
            'location_accuracy' => 'float',
            'location_updated_at' => 'datetime',
        ];
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function sendEmailVerificationNotification()
    {
        $code = (string) random_int(100000, 999999);

        $this->forceFill([
            'email_verification_code' => Hash::make($code),
            'email_verification_code_expires_at' => now()->addMinutes(15),
        ])->save();

        try {
            $this->notify(new VerifyEmailWithCode($code));
            $this->verificationMailFailed = false;
        } catch (\Throwable $e) {
            report($e);
            $this->verificationMailFailed = true;
        }
    }

    public static function mailDeliveryConfigured(): bool
    {
        $mailer = (string) config('mail.default');

        if (in_array($mailer, ['log', 'array', 'null'], true)) {
            return false;
        }

        if ($mailer === 'smtp') {
            $username = (string) config('mail.mailers.smtp.username');
            $password = (string) config('mail.mailers.smtp.password');
            $from = (string) config('mail.from.address');

            if ($username === '' || $password === '' || $from === ''
                || str_contains($username, 'your-gmail-address')
                || str_contains($from, 'your-gmail-address')
                || str_contains($password, 'replace-with')) {
                return false;
            }
        }

        return true;
    }

    public function markEmailVerifiedCleanly(): void
    {
        $this->forceFill([
            'email_verified_at' => $this->email_verified_at ?? now(),
            'email_verification_code' => null,
            'email_verification_code_expires_at' => null,
        ])->save();
    }

    public function roleLabel(): string
    {
        return __(self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role));
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isLocal(): bool
    {
        return $this->role === self::ROLE_LOCAL;
    }

    /** @return array<string, string> */
    public static function roleOptions(): array
    {
        $options = [];

        foreach (self::ROLE_LABELS as $value => $label) {
            $options[$value] = __($label);
        }

        return $options;
    }
}
