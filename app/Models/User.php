<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'google_id', 'avatar_url', 'whatsapp', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'role' => UserRole::class,
        ];
    }

    /**
     * Satu nomor = satu bentuk tersimpan: spasi/strip dibuang, awalan +62/62 jadi 0 (0812…).
     */
    public static function normalizeWhatsapp(string $number): string
    {
        return preg_replace('/^(\+62|62)/', '0', preg_replace('/[\s\-]/', '', $number));
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function whatsapp(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value === null ? null : static::normalizeWhatsapp($value),
        );
    }

    /**
     * Hanya admin yang boleh masuk ke panel /admin.
     */
    /**
     * Akun dengan google_id hanya masuk lewat Google, selain itu email + password (lihat CustomerAuthController).
     */
    public function loginMethodLabel(): string
    {
        return $this->google_id !== null ? 'Google' : 'Email & password';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Pelanggan = semua user selain admin.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function customers(Builder $query): void
    {
        $query->where('role', '!=', UserRole::Admin);
    }

    /**
     * Total belanja (order sukses per `created_at`) sejak awal hari/bulan/tahun ini sebagai
     * `spent_today`, `spent_month`, `spent_year` (null bila belum ada order). Satu subquery per
     * periode, jadi sebutkan hanya periode yang dipakai.
     *
     * @param  Builder<User>  $query
     * @param  list<'today'|'month'|'year'>  $periods
     */
    #[Scope]
    protected function withSpending(Builder $query, array $periods = ['today', 'month', 'year']): void
    {
        $starts = ['today' => today(), 'month' => now()->startOfMonth(), 'year' => now()->startOfYear()];

        foreach ($periods as $period) {
            $query->withSum(["orders as spent_{$period}" => fn (Builder $orders) => $orders
                ->where('status', OrderStatus::Success)
                ->where('created_at', '>=', $starts[$period]),
            ], 'total');
        }
    }
}
