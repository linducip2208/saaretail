<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\HasRoles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements CanResetPasswordContract
{
    /** @use HasFactory<UserFactory> */
    use CanResetPassword, HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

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
        'commission_percent',
        'active',
        'product_scopes',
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
            'active' => 'boolean',
            'product_scopes' => 'array',
        ];
    }

    /**
     * Slug aplikasi/produk yang dibatasi untuk user ini.
     * Null/array kosong = tidak dibatasi (semua aplikasi aktif tenant).
     *
     * @return string[]
     */
    public function accessibleProductSlugs(): array
    {
        $scopes = $this->product_scopes;
        if (is_string($scopes)) {
            $scopes = json_decode($scopes, true) ?: [];
        }
        if (! is_array($scopes)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($slug): string => is_string($slug) ? strtolower(trim($slug)) : '',
            $scopes
        ))));
    }

    /**
     * Apakah user dibatasi ke aplikasi tertentu?
     */
    public function hasProductRestrictions(): bool
    {
        return ! $this->isSuperAdmin() && $this->accessibleProductSlugs() !== [];
    }

    /**
     * Cek apakah user boleh mengakses aplikasi/produk (slug produk).
     */
    public function canAccessProduct(string $productSlug): bool
    {
        $productSlug = strtolower(trim($productSlug));
        if ($productSlug === '' || $this->isSuperAdmin()) {
            return true;
        }

        $scopes = $this->accessibleProductSlugs();

        return $scopes === [] || in_array($productSlug, $scopes, true);
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class, 'user_outlet')->withTimestamps();
    }

    /**
     * Target notifikasi operasional: owner (string lawas, selalu superadmin)
     * ATAU user aktif yang memegang salah satu permission pivot.
     * Menggantikan whereIn('role', [...]) agar user dengan hak via pivot
     * tetap menerima notifikasi sesuai modulnya.
     *
     * @param string[] $slugs mis. ['*', 'view-finance']
     */
    public function scopeNotifyTargets(Builder $query, array $slugs = ['*']): void
    {
        $query->where('active', true)->where(function ($w) use ($slugs) {
            $w->where('role', 'owner')
                ->orWhereHas('roles.permissions', fn ($p) => $p->whereIn('permissions.slug', $slugs));
        });
    }

    /**
     * Kirim notifikasi reset password dengan identitas brand aktif.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    /**
     * Auto-sync kolom `role` (string lawas) ke pivot `role_user`
     * agar tidak divergen: role=owner tanpa pivot '*' = kehilangan
     * semua akses outlet. Hook ini menjamin pivot selalu terisi.
     */
    protected static function booted(): void
    {
        $syncRoleString = function (User $user): void {
            if (filled($user->role)) {
                $roleId = Role::where('slug', $user->role)->value('id');
                if ($roleId && ! $user->roles()->where('roles.id', $roleId)->exists()) {
                    $user->roles()->syncWithoutDetaching([$roleId]);
                }
            }
        };

        static::created($syncRoleString);
        static::updated($syncRoleString);

        // Pengaman terakhir (model-level, berlaku untuk semua jalur hapus
        // termasuk bulk action & force delete): tolak hapus diri sendiri
        // dan owner aktif terakhir. policy + UI menyembunyikan tombolnya;
        // ini jaring pengaman bila request dibuat manual.
        static::deleting(function (User $user): bool {
            if (! auth()->check()) {
                return true;
            }
            if ((int) $user->id === (int) auth()->id()) {
                return false;
            }
            if ($user->isSuperAdmin() && static::otherActiveSuperAdmins($user)->doesntExist()) {
                return false;
            }

            return true;
        });
    }

    /**
     * Get outlet IDs this user can access.
     * Owner with '*' permission (atau kolom role=owner sebagai fallback
     * bila pivot role belum tersinkron) sees all outlets.
     * Others only see their assigned outlets.
     */
    public function getAccessibleOutletIds(): array
    {
        if (($this->role ?? null) === 'owner' || $this->hasPermission('*')) {
            return Outlet::pluck('id')->toArray();
        }

        return $this->outlets()->where('active', true)->pluck('outlets.id')->toArray();
    }

    /**
     * Get accessible outlets as a query builder.
     */
    public function accessibleOutlets()
    {
        if (($this->role ?? null) === 'owner' || $this->hasPermission('*')) {
            return Outlet::where('active', true)->orderBy('name');
        }

        return $this->outlets()->where('active', true)->orderBy('name');
    }

    /**
     * Superadmin untuk keperluan proteksi: kolom role lawas ATAU permission '*'.
     */
    public function isSuperAdmin(): bool
    {
        return ($this->getAttribute('role') ?? null) === 'owner' || $this->hasPermission('*');
    }

    /**
     * Owner aktif lain selain user yang diberikan (untuk proteksi owner terakhir).
     */
    public static function otherActiveSuperAdmins(User $except): \Illuminate\Database\Eloquent\Builder
    {
        $ownerRoleId = \App\Models\Role::where('slug', 'owner')->value('id');

        return static::query()
            ->where('active', true)
            ->where('id', '!=', $except->id)
            ->where(function ($q) use ($ownerRoleId) {
                $q->where('role', 'owner');
                if ($ownerRoleId) {
                    $q->orWhereHas('roles', fn ($r) => $r->where('roles.id', $ownerRoleId));
                }
            });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function stockOpnames(): HasMany
    {
        return $this->hasMany(StockOpname::class);
    }

    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function employeeOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'employee_id');
    }
}
