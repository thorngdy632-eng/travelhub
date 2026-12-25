<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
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
