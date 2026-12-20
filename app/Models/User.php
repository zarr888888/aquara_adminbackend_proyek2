<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property string|int|null $otp
 * @property string|null $otp_expired_at
 */

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, LogsActivity;

    public const ADMIN_PANEL_ROLES = ['Admin Dinas', 'super_admin'];

    /**
     * Activity Log configuration
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['id', 'email_verified_at', 'otp_email_verified_at', 'phone_verified_at'])
            ->logOnlyDirty();
    }

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'google_id',
        'password',
        'foto_profil',
        'fokus_budidaya',
    ];

    /**
     * The attributes that should be hidden.
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp',
        'otp_expired_at',
        'otp_email_verified_at',
        'phone_verified_at',
    ];

    /**
     * Cast attributes
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Allow user to access Filament Admin Panel
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnyRole(self::ADMIN_PANEL_ROLES);
    }

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            // Unverified edits (including Filament) must not transfer contact proof.
            foreach (['email' => 'otp_email_verified_at', 'phone' => 'phone_verified_at'] as $contact => $proof) {
                if ($user->isDirty($contact) && ! $user->isDirty($proof)) {
                    $user->{$proof} = null;
                }
            }
        });
    }
}