<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function __invoke(Request $request, MembershipService $membership): Response
    {
        $user = $request->user();
        $spend = $user ? $membership->lifetimeSpend($user) : 0;
        $currentTier = $user ? $membership->currentTier($spend) : null;
        $nextTier = $user ? $membership->nextTier($spend) : null;

        return Inertia::render('Member/Index', [
            'tiers' => collect($membership->tiers())
                ->map(fn (array $tier): array => [
                    'key' => $tier['key'],
                    'label' => $tier['label'],
                    'minSpend' => $this->rupiah($tier['min_spend']),
                    'accent' => $tier['accent'],
                    'benefits' => $tier['benefits'],
                    'achieved' => $user !== null && $spend >= $tier['min_spend'],
                    'isCurrent' => $currentTier !== null && $currentTier['key'] === $tier['key'],
                ])
                ->values(),
            'membership' => $user === null ? null : [
                'currentTier' => [
                    'key' => $currentTier['key'],
                    'label' => $currentTier['label'],
                ],
                'nextTier' => $nextTier === null ? null : [
                    'key' => $nextTier['key'],
                    'label' => $nextTier['label'],
                    'minSpend' => $this->rupiah($nextTier['min_spend']),
                ],
                'lifetimeSpend' => $this->rupiah($spend),
                'successOrders' => $user->orders()->where('status', OrderStatus::Success)->count(),
                'memberSince' => $user->created_at?->translatedFormat('d M Y'),
                'progressPercent' => $membership->progressPercent($spend),
                'remainingToNext' => ($remaining = $membership->remainingToNext($spend)) === null ? null : $this->rupiah($remaining),
            ],
            'recentOrders' => $user === null ? [] : $this->recentOrders($user),
        ]);
    }

    /**
     * @return array<int, array{invoice: string, gameName: ?string, productName: string, total: string, status: array{value: string, label: string, color: string}, createdAt: ?string, url: string}>
     */
    private function recentOrders(User $user): array
    {
        return $user->orders()
            ->with('game')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Order $order): array => [
                'invoice' => $order->invoice,
                'gameName' => $order->game?->name,
                'productName' => $order->product_name,
                'total' => $this->rupiah($order->total),
                'status' => [
                    'value' => $order->status->value,
                    'label' => $order->status->getLabel(),
                    'color' => $order->status->getColor(),
                ],
                'createdAt' => $order->created_at?->translatedFormat('d M Y, H:i'),
                'url' => route('invoice.show', $order),
            ])
            ->values()
            ->all();
    }

    private function rupiah(int $amount): string
    {
        return Number::currency($amount, 'IDR', 'id');
    }
}
