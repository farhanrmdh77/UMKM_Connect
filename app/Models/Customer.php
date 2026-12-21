<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use BelongsToStore, HasFactory, SoftDeletes;

    protected $fillable = [
        'store_id',
        'name',
        'whatsapp_number',
        'email',
        'birth_date',
        'total_points',
        'lifetime_points',
        'total_spent',
        'last_visit_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (Customer $customer): void {
            if ((int) ($customer->lifetime_points ?? 0) < (int) ($customer->total_points ?? 0)) {
                $customer->lifetime_points = (int) $customer->total_points;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'total_points' => 'integer',
            'lifetime_points' => 'integer',
            'total_spent' => 'decimal:2',
            'last_visit_at' => 'datetime',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getLoyaltyTierAttribute(): string
    {
        $vipThreshold = $this->store?->vip_points_threshold ?? 1000;
        $vipSpentThreshold = $this->store?->vip_spent_threshold ?? 300000;
        $effectiveLifetime = max((int) $this->lifetime_points, (int) $this->total_points);

        if ($effectiveLifetime >= $vipThreshold || ($vipSpentThreshold > 0 && (float) $this->total_spent >= $vipSpentThreshold)) {
            return 'VIP';
        }

        if ($effectiveLifetime >= 300) {
            return 'Silver';
        }

        return 'Bronze';
    }

    public function scopeSegment(Builder $query, string $segment, int $vipThreshold = 1000, int $vipSpentThreshold = 300000): Builder
    {
        return match ($segment) {
            'inactive_30_days' => $query->where(function (Builder $q): void {
                $cutoff = now()->subDays(30);
                $q->where('last_visit_at', '<=', $cutoff)
                    ->orWhere(function (Builder $sub) use ($cutoff): void {
                        $sub->whereNull('last_visit_at')->where('created_at', '<=', $cutoff);
                    });
            }),
            'vip' => $query->where(function (Builder $q) use ($vipThreshold, $vipSpentThreshold): void {
                $q->where('lifetime_points', '>=', $vipThreshold)
                    ->orWhere('total_points', '>=', $vipThreshold);

                if ($vipSpentThreshold > 0) {
                    $q->orWhere('total_spent', '>=', $vipSpentThreshold);
                }
            }),
            default => $query,
        };
    }

    public static function whatsappExistsInCurrentStore(string $normalizedWa, ?int $ignoreId = null): bool
    {
        return static::query()
            ->where('whatsapp_number', $normalizedWa)
            ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function scopeEmailable(Builder $query): Builder
    {
        return $query->whereNotNull('email')->where('email', '!=', '');
    }

    public static function normalizeWhatsapp(string $number): string
    {
        $cleaned = preg_replace('/[^0-9]/', '', $number) ?? '';
        if (str_starts_with($cleaned, '0')) {
            return '62' . substr($cleaned, 1);
        }

        return $cleaned;
    }
}
