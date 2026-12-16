<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\Order;
use App\Models\Product;
use App\Services\Payment\DuitkuService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman storefront (Inertia + Vue). Props ditulis eksplisit: semua prop Inertia
 * tercetak sebagai JSON di sumber halaman, jadi kolom internal (harga modal, SKU
 * supplier, kredensial) tidak boleh ikut terkirim tanpa sengaja.
 */
class StorefrontController extends Controller
{
    /** Akun per halaman di daftar lengkap (/akun dan halaman game); kelipatan 2 dan 3 untuk kisi 2/3 kolom. */
    private const ACCOUNTS_PER_PAGE = 12;

    public function home(): Response
    {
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

        // Beranda: 5 akun tersedia terbaru, akun terjual tidak tampil di sini (daftar lengkap di /akun).
        $availableAccounts = GameAccount::query()
            ->where('status', AccountStatus::Available)
            ->with('game')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (GameAccount $account): array => $this->accountListing($account))
            ->values();

        return Inertia::render('Home', [
            'banners' => $banners,
            'categories' => $this->categoryProps(),
            'flashSaleItems' => $flashSaleProducts->concat($flashSaleAccounts)->values(),
            'availableAccounts' => $availableAccounts,
        ]);
    }

    /**
     * Halaman khusus semua game top up (bagian "Top Up Game" di beranda).
     */
    public function games(): Response
    {
        return Inertia::render('Games', ['categories' => $this->categoryProps()]);
    }

    /**
     * Halaman khusus semua stok akun (beranda hanya memuat 5 terbaru), dipaginasi di server. Akun terjual ikut
     * tampil, bertanda Sold Out. `?game={slug}` memfilter per game, `?halaman=N` pindah halaman.
     */
    public function accounts(Request $request): Response
    {
        $games = Game::query()
            ->withCount([
                'gameAccounts as listed_count' => fn (Builder $accounts) => $accounts->whereIn('status', [AccountStatus::Available, AccountStatus::Sold]),
                'gameAccounts as available_count' => fn (Builder $accounts) => $accounts->where('status', AccountStatus::Available),
            ])
            ->orderBy('name')
            ->get()
            ->filter(fn (Game $game): bool => $game->listed_count > 0)
            ->values();

        $activeGame = $games->firstWhere('slug', $request->query('game'));

        return Inertia::render('Accounts', [
            'accounts' => $this->paginatedAccounts(
                $this->listedAccounts()->when($activeGame, fn (Builder $query) => $query->whereBelongsTo($activeGame)),
                fn (GameAccount $account): array => $this->accountListing($account),
            ),
            'games' => $games->map(fn (Game $game): array => ['slug' => $game->slug, 'name' => $game->name, 'count' => $game->listed_count])->all(),
            'activeGame' => $activeGame?->slug,
            'totalCount' => $games->sum('listed_count'),
            'availableCount' => $activeGame ? $activeGame->available_count : $games->sum('available_count'),
        ]);
    }

    public function account(GameAccount $gameAccount): Response
    {
        abort_unless(in_array($gameAccount->status, [AccountStatus::Available, AccountStatus::Sold], true), 404);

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

        $accounts = $this->paginatedAccounts(
            GameAccount::query()
                ->whereBelongsTo($game)
                ->whereIn('status', [AccountStatus::Available, AccountStatus::Sold])
                ->orderByRaw("status = 'sold'")
                ->orderBy('price')
                ->orderBy('id'),
            fn (GameAccount $account): array => $this->accountCard($account),
        );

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
            'accounts' => [...$accounts, 'available' => $game->gameAccounts()->where('status', AccountStatus::Available)->count()],
            // Closure: Duitku hanya dipanggil saat pembeli memilih item (partial reload ?product=ID).
            'paymentChannels' => fn (): array => $this->paymentChannels($game, $request->integer('product'), $duitku),
            'checkoutUrl' => route('checkout.store', $game),
            // Null = game tidak punya kode cek nickname Melo; pembeli tetap bisa lanjut bayar.
            'nicknameUrl' => $game->melo_game_code ? route('nickname.check', $game) : null,
        ]);
    }

    /**
     * Saran pencarian header beranda: game, item top up, dan akun yang dijual. Setiap kata harus cocok
     * di nama item atau nama game-nya, jadi "mobile 86" menemukan "86 Diamonds" Mobile Legends.
     *
     * @return JsonResponse<array{games: list<array<string, mixed>>, products: list<array<string, mixed>>, accounts: list<array<string, mixed>>}>
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'max:50']]);

        // % dan _ adalah wildcard LIKE; dibuang karena tidak berarti apa pun untuk nama game/item.
        $words = collect(preg_split('/\s+/', str_replace(['%', '_', '\\'], '', $validated['q'])))
            ->filter(fn (string $word): bool => $word !== '')
            ->take(5)
            ->all();

        if ($words === []) {
            return response()->json(['games' => [], 'products' => [], 'accounts' => []]);
        }

        $matchesWords = function (Builder $query, array $columns, ?string $gameRelation = null) use ($words): void {
            foreach ($words as $word) {
                $query->where(function (Builder $match) use ($word, $columns, $gameRelation): void {
                    foreach ($columns as $column) {
                        $match->orWhere($column, 'like', "%{$word}%");
                    }

                    if ($gameRelation !== null) {
                        $match->orWhereHas($gameRelation, fn (Builder $game) => $game->where('name', 'like', "%{$word}%"));
                    }
                });
            }
        };

        $games = Game::query()
            ->active()
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->tap(fn (Builder $query) => $matchesWords($query, ['name', 'publisher']))
            ->limit(5)
            ->get()
            ->map(fn (Game $game): array => $this->gameSummary($game));

        $products = Product::query()
            ->active()
            ->whereHas('game', fn (Builder $game) => $game->where('is_active', true))
            ->tap(fn (Builder $query) => $matchesWords($query, ['name'], 'game'))
            ->with('game')
            ->limit(6)
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'gameName' => $product->game->name,
                'thumbnailUrl' => $product->game->thumbnail ? Storage::disk('public')->url($product->game->thumbnail) : null,
                'price' => $this->rupiah($product->price),
                'url' => route('game.show', ['game' => $product->game, 'product' => $product->id]),
            ]);

        $accounts = GameAccount::query()
            ->where('status', AccountStatus::Available)
            ->tap(fn (Builder $query) => $matchesWords($query, ['name'], 'game'))
            ->with('game')
            ->orderBy('price')
            ->limit(4)
            ->get()
            ->map(fn (GameAccount $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'gameName' => $account->game->name,
                'thumbnailUrl' => $this->accountImageUrls($account)[0]
                    ?? ($account->game->thumbnail ? Storage::disk('public')->url($account->game->thumbnail) : null),
                'price' => $this->rupiah($account->price),
                'url' => route('account.show', $account),
            ]);

        return response()->json([
            'games' => $games->values(),
            'products' => $products->values(),
            'accounts' => $accounts->values(),
        ]);
    }

    public function orderLookup(): Response
    {
        return Inertia::render('CekPesanan');
    }

    /**
     * Invoice yang tidak ada kembali ke form dengan galat (bukan halaman 404), supaya salah ketik mudah dibetulkan.
     */
    public function findOrder(Request $request): RedirectResponse
    {
        $order = Order::query()->where('invoice', $request->string('invoice')->trim()->upper()->toString())->first();

        if ($order === null) {
            throw ValidationException::withMessages(['invoice' => 'Nomor invoice tidak ditemukan. Periksa lagi lalu coba kembali.']);
        }

        return to_route('invoice.show', $order);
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
                    ? [
                        'code' => $order->payment_code,
                        'url' => $order->payment_url,
                        'qrImage' => DuitkuService::qrisImage($order),
                        // Sisa detik dihitung di server (bukan jam perangkat); browser menghitung mundur dari angka ini.
                        'secondsLeft' => $order->expired_at ? max(0, (int) now()->diffInSeconds($order->expired_at, absolute: false)) : null,
                    ]
                    : null,
                'serialNumber' => $isSuccessful ? $order->serial_number : null,
            ],
        ]);
    }

    /**
     * Unduh QR QRIS sebagai PNG. Hanya selama order masih menunggu pembayaran, sama dengan tampilan di halaman invoice.
     */
    public function invoiceQris(Order $order): HttpResponse
    {
        $png = $order->status === OrderStatus::Pending ? DuitkuService::qrisPng($order) : null;

        abort_if($png === null, 404);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="QRIS-'.$order->invoice.'.png"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Kategori aktif beserta game aktifnya, untuk beranda dan halaman semua game.
     *
     * @return list<array{slug: string, name: string, games: list<array<string, mixed>>}>
     */
    private function categoryProps(): array
    {
        return Category::query()
            ->active()
            ->with(['games' => fn ($query) => $query->active()])
            ->get()
            ->map(fn (Category $category): array => [
                'slug' => $category->slug,
                'name' => $category->name,
                'games' => $category->games->map(fn (Game $game): array => $this->gameSummary($game))->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Akun untuk daftar (beranda dan halaman semua akun). Relasi `game` harus sudah dimuat.
     *
     * @return array<string, mixed>
     */
    private function accountListing(GameAccount $account): array
    {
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
    }

    /**
     * Akun yang tampil di daftar: tersedia lebih dulu (termurah di atas), lalu yang terjual (Sold Out).
     * Akun nonaktif tidak tampil. Halaman detailnya (preview) terbuka untuk akun tersedia dan terjual.
     *
     * @return Builder<GameAccount>
     */
    private function listedAccounts(): Builder
    {
        return GameAccount::query()
            ->whereIn('status', [AccountStatus::Available, AccountStatus::Sold])
            ->with('game')
            ->orderByRaw("status = 'sold'")
            ->orderBy('price')
            ->orderBy('id');
    }

    /**
     * Satu halaman akun (`?halaman=N`) dengan bentuk props yang sama dengan riwayat pesanan. Halaman di luar
     * batas (tautan lama, atau akun dinonaktifkan) diganti halaman terakhir, bukan daftar kosong.
     *
     * @param  Builder<GameAccount>  $query  harus punya urutan deterministik (ada tie-breaker `id`)
     * @param  callable(GameAccount): array<string, mixed>  $toArray
     * @return array{data: Collection<int, array<string, mixed>>, currentPage: int, lastPage: int, total: int, prevUrl: ?string, nextUrl: ?string}
     */
    private function paginatedAccounts(Builder $query, callable $toArray): array
    {
        $page = $query->paginate(self::ACCOUNTS_PER_PAGE, pageName: 'halaman');

        if ($page->currentPage() > $page->lastPage()) {
            $page = $query->paginate(self::ACCOUNTS_PER_PAGE, pageName: 'halaman', page: $page->lastPage());
        }

        $page->withQueryString();

        return [
            'data' => $page->getCollection()->map($toArray)->values(),
            'currentPage' => $page->currentPage(),
            'lastPage' => $page->lastPage(),
            'total' => $page->total(),
            'prevUrl' => $page->previousPageUrl(),
            'nextUrl' => $page->nextPageUrl(),
        ];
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
     * @return array{price: string, strikePrice: ?string, discountPercent: ?int, isFlashSale: bool, isSold: bool}
     */
    private function accountPrices(GameAccount $account): array
    {
        $discountPercent = $account->discountPercent();

        return [
            'isSold' => $account->status === AccountStatus::Sold,
            'price' => $this->rupiah($account->price),
            'strikePrice' => $discountPercent !== null ? $this->rupiah($account->strike_price) : null,
            'discountPercent' => $discountPercent,
            'isFlashSale' => $account->is_flash_sale,
        ];
    }

    private function accountWhatsappUrl(GameAccount $account): ?string
    {
        $digits = Contact::adminWhatsappDigits();

        if ($digits === null || $account->status === AccountStatus::Sold) {
            return null;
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
