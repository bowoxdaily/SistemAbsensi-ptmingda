<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Auth\Passwords\CanResetPassword;
use App\Notifications\ResetPasswordNotification;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, CanResetPassword;

    /**
     * Fitur yang bisa di-whitelist per akun (dikelola superadmin).
     */
    public const FEATURES = [
        'mcu' => 'Data MCU',
        'baju' => 'Data Baju',
        'bpjs' => 'Data BPJS',
        'sdm' => 'SDM & Disiplin',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'google_id',
        'password',
        'profile_photo',
        'role',
        'features',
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
     * Append computed attributes to JSON.
     *
     * @var list<string>
     */
    protected $appends = [
        'profile_photo_url',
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
            'features' => 'array',
        ];
    }

    /**
     * Accessor for profile photo URL (local path or remote URL).
     */
    public function getProfilePhotoUrlAttribute(): ?string
    {
        $path = $this->profile_photo;

        if (!$path) {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        return \Illuminate\Support\Facades\Storage::disk('r2')->url(ltrim($path, '/'));
    }

    /**
     * Cek akses fitur yang di-whitelist superadmin.
     */
    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? [], true);
    }

    public function hasMcuAccess(): bool
    {
        return $this->hasFeature('mcu');
    }

    public function hasBajuAccess(): bool
    {
        return $this->hasFeature('baju');
    }

    public function hasBpjsAccess(): bool
    {
        return $this->hasFeature('bpjs');
    }

    public function hasSdmAccess(): bool
    {
        return $this->hasFeature('sdm');
    }

    /**
     * Relasi ke Employee
     */
    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * Send the password reset notification.
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
