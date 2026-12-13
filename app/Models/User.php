<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laragear\WebAuthn\Contracts\WebAuthnAuthenticatable;
use Laragear\WebAuthn\WebAuthnAuthentication;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail, WebAuthnAuthenticatable
{
    use HasApiTokens, Notifiable, WebAuthnAuthentication;

    // Privilege columns are deliberately not mass assignable.
    protected $fillable = ['name', 'email', 'password', 'locale', 'timezone', 'notification_prefs'];

    protected $hidden = ['password', 'remember_token', 'totp_secret', 'recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
            'totp_secret' => 'encrypted',
            'recovery_codes' => 'encrypted:array',
            'notification_prefs' => 'array',
            'is_super_admin' => 'bool',
            'is_developer' => 'bool',
        ];
    }

    public function memberships()
    {
        return $this->hasMany(Membership::class);
    }

    public function preferredLocale(): string
    {
        return $this->locale;
    }

    public function sendEmailVerificationNotification(): void
    {
        if (config('platform.require_verification')) {
            parent::sendEmailVerificationNotification();
        }
    }

    public function hasVerifiedEmail(): bool
    {
        return ! config('platform.require_verification') || $this->email_verified_at !== null;
    }
}
