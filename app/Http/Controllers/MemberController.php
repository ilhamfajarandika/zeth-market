<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    /**
     * Dashboard pelanggan login (route di grup `auth`). Tier/rank (MembershipService::currentTier dkk.) ditunda ke update berikutnya.
     */
    public function __invoke(Request $request, MembershipService $membership): Response
    {
        $user = $request->user();

        return Inertia::render('Member/Index', [
            'membership' => [
                'lifetimeSpend' => $this->rupiah($membership->lifetimeSpend($user)),
                'monthlySpend' => $this->rupiah($membership->monthlySpend($user)),
                'monthLabel' => now()->translatedFormat('F Y'),
                'successOrders' => $user->orders()->where('status', OrderStatus::Success)->count(),
                'memberSince' => $user->created_at?->translatedFormat('d M Y'),
            ],
            'recentOrders' => $this->recentOrders($user),
        ]);
    }

    /**
     * @return array<int, array{invoice: string, gameName: ?string, gameThumbnailUrl: ?string, productName: string, total: string, status: array{value: string, label: string, color: string}, createdAt: ?string, url: string}>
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
                'gameThumbnailUrl' => $order->game?->thumbnail ? Storage::disk('public')->url($order->game->thumbnail) : null,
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
