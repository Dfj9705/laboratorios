<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;

#[Fillable([
    'name',
    'email',
    'password',
    'is_active',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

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

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)
            ->withTimestamps();
    }

    public function accessibleBranches(): Builder
    {
        $query = Branch::query()
            ->where('is_active', true)
            ->whereHas(
                'brand',
                fn(Builder $query) =>
                    $query->where('is_active', true)
            )
            ->whereHas(
                'brand.organization',
                fn(Builder $query) =>
                    $query->where('is_active', true)
            );

        if (!$this->is_active) {
            return $query->whereRaw('1 = 0');
        }

        if (!$this->hasRole('super_admin')) {
            $query->whereHas(
                'users',
                fn(Builder $query) =>
                    $query->whereKey($this->getKey())
            );
        }

        return $query;
    }

    public function canAccessBranch(int $branchId): bool
    {
        return $this->accessibleBranches()
            ->whereKey($branchId)
            ->exists();
    }
}
