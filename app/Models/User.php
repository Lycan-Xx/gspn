<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\Email\Concerns\InteractsWithEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'last_login_at', 'email_verified_at'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasEmailAuthentication, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, InteractsWithEmailAuthentication, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => AccountStatus::class,
        ];
    }

    /**
     * While email verification is switched off (config gspn.require_email_verification), every
     * account counts as verified, so the `verified` middleware lets people straight in.
     * The real email_verified_at value is left untouched, so admins still see who confirmed.
     */
    public function hasVerifiedEmail(): bool
    {
        return ! config('gspn.require_email_verification') || parent::hasVerifiedEmail();
    }

    /**
     * No confirmation emails are sent while verification is switched off.
     */
    public function sendEmailVerificationNotification(): void
    {
        if (config('gspn.require_email_verification')) {
            parent::sendEmailVerificationNotification();
        }
    }

    /**
     * Only active admins and super admins may use the Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && $this->isActive();
    }

    public function isAdmin(): bool
    {
        return $this->role?->isAdmin() ?? false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isMember(): bool
    {
        return $this->role === Role::Member;
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    public function memberProfile(): HasOne
    {
        return $this->hasOne(MemberProfile::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class)->latest('created_at');
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeMembers(Builder $query): void
    {
        $query->where('role', Role::Member->value);
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeAdmins(Builder $query): void
    {
        $query->whereIn('role', [Role::Admin->value, Role::SuperAdmin->value]);
    }

    /**
     * Store emails in lowercase so uniqueness is case-insensitive on every database.
     */
    public function setEmailAttribute(?string $value): void
    {
        $this->attributes['email'] = $value === null ? null : mb_strtolower(trim($value));
    }
}
