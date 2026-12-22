<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use BelongsToOrganization;
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'institute_id',
        'role_id',
        'is_active',
        'organization_id',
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
            'is_active' => 'boolean',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function displayName(): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $this->name));

        return $name === '' ? 'User' : Str::title($name);
    }

    public function canAccessArea(string $area): bool
    {
        return $this->dashboardArea() === $area;
    }

    public function dashboardArea(): ?string
    {
        if (! $this->is_active) {
            return null;
        }

        return match (true) {
            $this->role?->slug === 'super-admin' && $this->institute_id === null => 'super-admin',
            in_array($this->role?->slug, ['institute-admin', 'staff'], true)
                && $this->institute_id !== null && $this->institute?->is_active === true => $this->role->slug,
            default => null,
        };
    }
}
