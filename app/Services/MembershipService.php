<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\User;

class MembershipService
{
    /**
     * @return array<int, array{key: string, label: string, min_spend: int, accent: string, benefits: array<int, string>}>
     */
    public function tiers(): array
    {
        return array_values((array) config('membership.tiers', []));
    }

    public function lifetimeSpend(User $user): int
    {
        return (int) $user->orders()
            ->where('status', OrderStatus::Success)
            ->sum('total');
    }

    /**
     * Total order sukses yang dibuat sejak tanggal 1 bulan berjalan (zona waktu aplikasi).
     */
    public function monthlySpend(User $user): int
    {
        return (int) $user->orders()
            ->where('status', OrderStatus::Success)
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('total');
    }

    /**
     * @return array{key: string, label: string, min_spend: int, accent: string, benefits: array<int, string>}
     */
    public function currentTier(int $spend): array
    {
        $current = $this->tiers()[0];

        foreach ($this->tiers() as $tier) {
            if ($spend >= $tier['min_spend']) {
                $current = $tier;
            }
        }

        return $current;
    }

    /**
     * @return array{key: string, label: string, min_spend: int, accent: string, benefits: array<int, string>}|null
     */
    public function nextTier(int $spend): ?array
    {
        foreach ($this->tiers() as $tier) {
            if ($spend < $tier['min_spend']) {
                return $tier;
            }
        }

        return null;
    }

    public function progressPercent(int $spend): int
    {
        $next = $this->nextTier($spend);

        if ($next === null) {
            return 100;
        }

        $current = $this->currentTier($spend);
        $span = $next['min_spend'] - $current['min_spend'];

        if ($span <= 0) {
            return 100;
        }

        return (int) max(0, min(100, floor((($spend - $current['min_spend']) / $span) * 100)));
    }

    public function remainingToNext(int $spend): ?int
    {
        $next = $this->nextTier($spend);

        return $next === null ? null : max(0, $next['min_spend'] - $spend);
    }
}
