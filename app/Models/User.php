<?php

namespace App\Models;

use App\Enums\RoleCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role_id',
        'nip',
        'sip',
        'phone',
        'unit_name',
        'is_active',
        'last_login_at',
        'last_login_ip',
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
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function roleCodes(): Collection
    {
        $codes = collect();

        if ($this->role?->code) {
            $codes->push($this->role->code);
        }

        if ($this->relationLoaded('roles') || $this->roles()->exists()) {
            $codes = $codes->merge($this->roles->pluck('code'));
        }

        return $codes->unique()->values();
    }

    public function hasRole(string|RoleCode $role): bool
    {
        $code = $role instanceof RoleCode ? $role->value : $role;

        return $this->roleCodes()->contains($code);
    }

    public function hasAnyRole(array $roles): bool
    {
        $expected = array_map(
            fn (string|RoleCode $role) => $role instanceof RoleCode ? $role->value : $role,
            $roles
        );

        return $this->roleCodes()->intersect($expected)->isNotEmpty();
    }

    public function isAdministrator(): bool
    {
        return $this->hasRole(RoleCode::ADMINISTRATOR);
    }

    public function allPermissionCodes(): Collection
    {
        $permissions = collect();

        if ($this->role) {
            $this->role->loadMissing('permissions');
            $permissions = $permissions->merge($this->role->permissions->pluck('code'));
        }

        $this->loadMissing('roles.permissions');
        foreach ($this->roles as $extraRole) {
            $permissions = $permissions->merge($extraRole->permissions->pluck('code'));
        }

        return $permissions->unique()->values();
    }

    public function hasPermission(string $permissionCode): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }

        return $this->allPermissionCodes()->contains($permissionCode);
    }

    public function roleBadgeColor(): string
    {
        $code = $this->role?->code;

        return RoleCode::tryFrom((string) $code)?->badgeColor() ?? 'secondary';
    }
}
