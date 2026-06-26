<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token', 'central_mfa_secret', 'central_mfa_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'immutable_datetime',
            'last_login_at' => 'immutable_datetime',
            'is_central_admin' => 'boolean',
            'central_permissions' => 'array',
            'central_mfa_secret' => 'encrypted',
            'central_mfa_recovery_codes' => 'array',
            'central_mfa_confirmed_at' => 'immutable_datetime',
            'central_mfa_last_counter' => 'integer',
            'password' => 'hashed',
        ];
    }

    public function canAccessCentral(): bool
    {
        return $this->is_central_admin && $this->status === 'active';
    }

    public function hasCentralPermission(string $permission): bool
    {
        if (! $this->canAccessCentral()) {
            return false;
        }

        if ($this->central_role === null || $this->central_role === 'super_admin') {
            return true;
        }

        $permissions = $this->central_permissions ?? [];

        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }

    public function hasCentralMfa(): bool
    {
        return $this->central_mfa_confirmed_at !== null && filled($this->central_mfa_secret);
    }
}
