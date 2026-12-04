<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\Order;
use App\Models\Product;
use App\Services\Payment\DuitkuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman storefront (Inertia + Vue). Props ditulis eksplisit: semua prop Inertia
 * tercetak sebagai JSON di sumber halaman, jadi kolom internal (harga modal, SKU
 * supplier, kredensial) tidak boleh ikut terkirim tanpa sengaja.
 */
class StorefrontController extends Controller
{
    public function home(): Response
    {
        $categories = Category::query()
            ->active()
            ->with(['games' => fn ($query) => $query->active()])
            ->get();

        $banners = Banner::query()
            ->active()
            ->get()
            ->map(fn (Banner $banner): array => [
                'id' => $banner->id,
                'imageUrl' => Storage::disk('public')->url($banner->image),
                'alt' => $banner->alt ?? $banner->title ?? 'Banner promo',
                'linkUrl' => $banner->link_url,
            ])
            ->values();

        // Flash Sale = item yang saklarnya dinyalakan admin; harga tetap harga jual + harga coret.
        $flashSaleProducts = Product::query()
            ->active()
            ->where('is_flash_sale', true)
            ->whereHas('game', fn ($query) => $query->where('is_active', true))
            ->with('game')
            ->limit(8)
            ->get()
            ->map(function (Product $product): array {
                $hasStrikePrice = $product->strike_price !== null && $product->strike_price > $product->price;
                $discountPercent = $hasStrikePrice
                    ? (int) round((($product->strike_price - $product->price) / $product->strike_price) * 100)
                    : null;

                return [
                    'kind' => 'product',
                    'id' => $product->id,
                    'name' => $product->name,
                    'gameName' => $product->game->name,
                    'gameThumbnailUrl' => $product->game->thumbnail ? Storage::disk('public')->url($product->game->thumbnail) : null,
                    'price' => $this->rupiah($product->price),
                    'strikePrice' => $hasStrikePrice ? $this->rupiah($product->strike_price) : null,
                    'discountPercent' => $discountPercent,
                    'url' => route('game.show', ['game' => $product->game, 'product' => $product->id]),
                ];
            })
            ->values();

        $flashSaleAccounts = GameAccount::query()
            ->where('status', AccountStatus::Available)
            ->where('is_flash_sale', true)
            ->with('game')
            ->orderBy('price')
            ->limit(8)
            ->get()
            ->map(fn (GameAccount $account): array => [
                'kind' => 'account',
                'id' => $account->id,
                'name' => $account->name,
                'gameName' => $account->game->name,
                'gameThumbnailUrl' => $account->game->thumbnail ? Storage::disk('public')->url($account->game->thumbnail) : null,
                ...$this->accountPrices($account),
                'url' => route('account.show', $account),
            ]);

        $availableAccounts = GameAccount::query()
            ->where('status', AccountStatus::Available)
            ->with('game')
            ->orderBy('price')
            ->limit(8)
            ->get()
            ->map(function (GameAccount $account): array {
                $images = $this->accountImageUrls($account);

                return [
                    'id' => $account->id,
                    'name' => $account->name,
                    'gameName' => $account->game->name,
                    'gameThumbnailUrl' => $account->game->thumbnail ? Storage::disk('public')->url($account->game->thumbnail) : null,
                    'photoUrl' => $images[0] ?? null,
                    ...$this->accountPrices($account),
                    'publicInfo' => $account->publicInfoText(),
                    'url' => route('account.show', $account),
                    'whatsappUrl' => $this->accountWhatsappUrl($account),
                ];
            })
            ->values();

        return Inertia::render('Home', [
            'banners' => $banners,
            'categories' => $categories->map(fn (Category $category): array => [
                'slug' => $category->slug,
                'name' => $category->name,
                'games' => $category->games->map(fn (Game $game): array => $this->gameSummary($game))->values(),
            ])->values(),
            'flashSaleItems' => $flashSaleProducts->concat($flashSaleAccounts)->values(),
            'availableAccounts' => $availableAccounts,
        ]);
    }

    public function account(GameAccount $gameAccount): Response
    {
        abort_unless($gameAccount->status === AccountStatus::Available, 404);

        $gameAccount->load('game');

        return Inertia::render('Account', [
            'account' => [
                ...$this->accountCard($gameAccount),
                'gameName' => $gameAccount->game->name,
                'gameThumbnailUrl' => $gameAccount->game->thumbnail ? Storage::disk('public')->url($gameAccount->game->thumbnail) : null,
                'publicInfoHtml' => $gameAccount->publicInfoHtml(),
                'postedAt' => $gameAccount->created_at?->translatedFormat('d F Y'),
                'gameUrl' => $gameAccount->game->is_active ? route('game.show', $gameAccount->game) : null,
            ],
        ]);
    }

    public function game(Request $request, Game $game, DuitkuService $duitku): Response
    {
        abort_unless($game->is_active, 404);

        $products = $game->products()
            ->active()
            ->get()
            ->map(fn (Product $product): array => $this->productCard($product))
            ->values();

        $accounts = $game->gameAccounts()
            ->where('status', AccountStatus::Available)
            ->orderBy('price')
            ->get()
            ->map(fn (GameAccount $account): array => $this->accountCard($account))
            ->values();

        return Inertia::render('Game', [
            'game' => [
                ...$this->gameSummary($game),
                'bannerUrl' => $game->banner ? Storage::disk('public')->url($game->banner) : null,
                'instruction' => $game->instruction,
                'requiresZoneId' => $game->requires_zone_id,
                'userIdLabel' => $game->user_id_label,
                'zoneIdLabel' => $game->zone_id_label,
            ],
            'products' => $products,
            'accounts' => $accounts,
            // Closure: Duitku hanya dipanggil saat pembeli memilih item (partial reload ?product=ID).
            'paymentChannels' => fn (): array => $this->paymentChannels($game, $request->integer('product'), $duitku),
            'checkoutUrl' => route('checkout.store', $game),
            // Null = game tidak punya kode cek nickname Melo; pembeli tetap bisa lanjut bayar.
            'nicknameUrl' => $game->melo_game_code ? route('nickname.check', $game) : null,
        ]);
    }

    public function orderLookup(): Response
    {
        return Inertia::render('CekPesanan');
    }

    public function invoice(Order $order): Response
    {
        $order->load('game');

        $isSuccessful = $order->status === OrderStatus::Success;

        return Inertia::render('Invoice', [
            'order' => [
                'invoice' => $order->invoice,
                'status' => [
                    'value' => $order->status->value,
                    'label' => $order->status->getLabel(),
                    'color' => $order->status->getColor(),
                    'isFinal' => $order->status->isFinal(),
                ],
                'gameName' => $order->game->name,
                'productName' => $order->product_name,
                'target' => $order->target_user_id
                    ? $order->target_user_id.($order->target_zone_id ? ' ('.$order->target_zone_id.')' : '')
                    : null,
                'paymentMethod' => $order->payment_method
                    ? $order->payment_method.' ('.DuitkuService::channelGroup($order->payment_method).')'
                    : null,
                'createdAt' => $order->created_at?->translatedFormat('d M Y, H:i'),
                'expiresAt' => $order->expired_at?->translatedFormat('d M Y, H:i'),
                'price' => $this->rupiah($order->price),
                'fee' => $this->rupiah($order->fee),
                'total' => $this->rupiah($order->total),
                'payment' => $order->status === OrderStatus::Pending
                    ? ['code' => $order->payment_code, 'url' => $order->payment_url, 'qrImage' => DuitkuService::qrisImage($order)]
                    : null,
                'serialNumber' => $isSuccessful ? $order->serial_number : null,
            ],
        ]);
    }

    /**
     * @return array{slug: string, name: string, publisher: ?string, url: string, thumbnailUrl: ?string, isPopular: bool}
     */
    private function gameSummary(Game $game): array
    {
        return [
            'slug' => $game->slug,
            'name' => $game->name,
            'publisher' => $game->publisher,
            'url' => route('game.show', $game),
            'thumbnailUrl' => $game->thumbnail ? Storage::disk('public')->url($game->thumbnail) : null,
            'isPopular' => $game->is_popular,
        ];
    }

    /**
     * @return array{id: int, name: string, group: ?string, price: string, strikePrice: ?string, isFlashSale: bool}
     */
    private function productCard(Product $product): array
    {
        $hasStrikePrice = $product->strike_price !== null && $product->strike_price > $product->price;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'group' => $product->group,
            'price' => $this->rupiah($product->price),
            'strikePrice' => $hasStrikePrice ? $this->rupiah($product->strike_price) : null,
            'isFlashSale' => $product->is_flash_sale,
        ];
    }

    /**
     * Akun yang dijual: hanya field yang boleh tampil (tanpa status internal atau kredensial).
     *
     * @return array{id: int, name: string, price: string, publicInfo: ?string, photoUrl: ?string, images: list<string>, whatsappUrl: ?string}
     */
    private function accountCard(GameAccount $account): array
    {
        $images = $this->accountImageUrls($account);

        return [
            'id' => $account->id,
            'name' => $account->name,
            ...$this->accountPrices($account),
            'publicInfo' => $account->publicInfoText(),
            'photoUrl' => $images[0] ?? null,
            'images' => $images,
            'whatsappUrl' => $this->accountWhatsappUrl($account),
        ];
    }

    /**
     * @return array{price: string, strikePrice: ?string, discountPercent: ?int, isFlashSale: bool}
     */
    private function accountPrices(GameAccount $account): array
    {
        $discountPercent = $account->discountPercent();

        return [
            'price' => $this->rupiah($account->price),
            'strikePrice' => $discountPercent !== null ? $this->rupiah($account->strike_price) : null,
            'discountPercent' => $discountPercent,
            'isFlashSale' => $account->is_flash_sale,
        ];
    }

    private function accountWhatsappUrl(GameAccount $account): ?string
    {
        $rawNumber = (string) config('services.whatsapp.admin_number', '');
        $digits = preg_replace('/\D+/', '', $rawNumber) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        $gameName = $account->relationLoaded('game') && $account->game ? $account->game->name : 'Game';
        $message = "Halo admin, saya tertarik membeli akun {$gameName}: {$account->name} ({$this->rupiah($account->price)}).";

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    /**
     * @return list<string>
     */
    private function accountImageUrls(GameAccount $account): array
    {
        return collect($account->images ?? [])
            ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
            ->map(fn (string $path): string => Storage::disk('public')->url($path))
            ->values()
            ->all();
    }

    /**
     * Metode bayar untuk produk top up terpilih. Nominal dan fee dihitung server dari harga produk.
     *
     * @return list<array{code: string, name: string, group: string, iconUrl: ?string, fee: string, total: string}>
     */
    private function paymentChannels(Game $game, int $productId, DuitkuService $duitku): array
    {
        $product = $game->products()->active()->find($productId);

        if ($product === null) {
            return [];
        }

        return array_map(fn (array $channel): array => [
            ...$channel,
            'fee' => $this->rupiah($channel['fee']),
            'total' => $this->rupiah($product->price + $channel['fee']),
        ], $duitku->paymentChannels($product->price));
    }

    private function rupiah(string|int|float|null $amount): string
    {
        return Number::currency((float) $amount, 'IDR', 'id');
    }
}
