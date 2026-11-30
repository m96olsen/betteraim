<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'club'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function shootingSessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ShootingSession::class);
    }

    public function isPremium(): bool
    {
        return $this->tier === 'premium';
    }

    /**
     * Får användaren använda en funktion? Enda stället där nivåer kontrolleras.
     */
    public function canUseFeature(string $feature): bool
    {
        if (! config('betteraim.billing_enabled')) {
            return true;
        }

        return config("betteraim.features.$feature") === 'free' || $this->isPremium();
    }
}
