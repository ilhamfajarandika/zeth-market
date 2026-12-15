<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['inertia.ssr.enabled' => false]);
    }

    public function test_home_lists_only_active_games(): void
    {
        $visible = Game::factory()->create(['name' => 'Visible Game']);
        Game::factory()->for($visible->category)->create(['name' => 'Hidden Game', 'is_active' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('categories', 1)
                ->has('categories.0.games', 1)
                ->where('categories.0.games.0.name', 'Visible Game')
                ->where('categories.0.games.0.url', route('game.show', $visible)));
    }

    public function test_home_exposes_game_thumbnail_url_from_public_disk(): void
    {
        Game::factory()->create([
            'name' => 'Mobile Legends',
            'thumbnail' => 'icon-games/mobile-legends-bang-bang.webp',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('categories.0.games.0.thumbnailUrl', url('storage/icon-games/mobile-legends-bang-bang.webp')));
    }

    public function test_home_lists_only_active_banners_in_order(): void
    {
        $second = Banner::factory()->create(['title' => 'Second', 'sort' => 2]);
        $first = Banner::factory()->create(['title' => 'First', 'sort' => 1]);
        Banner::factory()->inactive()->create(['title' => 'Hidden', 'sort' => 0]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('banners', 2)
                ->where('banners.0.id', $first->id)
                ->where('banners.1.id', $second->id));
    }

    public function test_banner_without_alt_falls_back_to_title(): void
    {
        $banner = Banner::factory()->create(['title' => 'Promo Mingguan', 'alt' => null]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('banners.0.id', $banner->id)
                ->where('banners.0.alt', 'Promo Mingguan')
                ->where('banners.0.linkUrl', null));
    }

    public function test_inactive_game_page_returns_not_found(): void
    {
        $game = Game::factory()->create(['is_active' => false]);

        $this->get(route('game.show', $game))->assertNotFound();
    }

    public function test_storefront_shares_the_brand_logo(): void
    {
        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('logoUrl', asset('images/logo.png')));
    }

    public function test_storefront_pages_link_the_logo_favicon(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('favicon-32x32.png', false)
            ->assertSee('apple-touch-icon.png', false);
    }

    public function test_storefront_exposes_only_storefront_routes_to_ziggy(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('"orders.index"', false)
            ->assertSee('"logout"', false)
            ->assertDontSee('filament.admin', false)
            ->assertDontSee('webhook.', false);
    }

    public function test_order_lookup_page_is_separate_from_home(): void
    {
        $this->get(route('cek-pesanan'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('CekPesanan'));

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('invoice-number', false);
    }

    public function test_missing_page_renders_inertia_error_page(): void
    {
        $this->get('/halaman-tidak-ada')
            ->assertNotFound()
            ->assertInertia(fn ($page) => $page->component('Error')->where('status', 404));
    }

    public function test_home_lists_available_accounts_even_when_their_game_is_inactive(): void
    {
        $game = Game::factory()->create(['is_active' => false]);
        GameAccount::factory()->for($game)->create(['status' => AccountStatus::Available, 'name' => 'Akun Tersembunyi']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Akun Tersembunyi');
    }

    public function test_game_page_lists_available_accounts_first_then_sold_out_ones_but_never_disabled(): void
    {
        $game = Game::factory()->create();
        GameAccount::factory()->for($game)->create(['name' => 'Akun Ready', 'price' => 100000, 'public_info' => 'Rank Mythic']);
        GameAccount::factory()->sold()->for($game)->create(['name' => 'Akun Terjual', 'price' => 50000]);
        GameAccount::factory()->for($game)->create(['name' => 'Akun Nonaktif', 'status' => AccountStatus::Disabled]);
        GameAccount::factory()->for(Game::factory())->create(['name' => 'Akun Game Lain']);

        $this->get(route('game.show', $game))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Game')
                ->has('accounts.data', 2)
                ->where('accounts.total', 2)
                ->where('accounts.available', 1)
                ->where('accounts.data.0.name', 'Akun Ready')
                ->where('accounts.data.0.isSold', false)
                ->where('accounts.data.0.publicInfo', 'Rank Mythic')
                ->where('accounts.data.0.price', Number::currency(100000, 'IDR', 'id'))
                ->where('accounts.data.1.name', 'Akun Terjual')
                ->where('accounts.data.1.isSold', true)
                ->where('accounts.data.1.whatsappUrl', null));
    }

    public function test_games_page_lists_only_active_games(): void
    {
        $visible = Game::factory()->create(['name' => 'Visible Game']);
        Game::factory()->for($visible->category)->create(['name' => 'Hidden Game', 'is_active' => false]);

        $this->get(route('game.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Games')
                ->has('categories.0.games', 1)
                ->where('categories.0.games.0.url', route('game.show', $visible)));
    }

    public function test_home_lists_the_five_newest_available_accounts_and_hides_sold_ones(): void
    {
        foreach (range(1, 6) as $number) {
            GameAccount::factory()->create(['name' => "Akun {$number}", 'created_at' => now()->subDays($number)]);
        }
        GameAccount::factory()->sold()->create(['name' => 'Akun Terjual', 'created_at' => now()]);

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('availableAccounts', 5)
                ->where('availableAccounts.0.name', 'Akun 1')
                ->where('availableAccounts.4.name', 'Akun 5')
                ->where('availableAccounts.0.isSold', false)
                ->missing('availableAccounts.5'));
    }

    public function test_accounts_page_lists_every_account_and_marks_sold_ones_last(): void
    {
        foreach (range(1, 10) as $number) {
            GameAccount::factory()->create(['name' => "Akun {$number}", 'price' => $number * 1000]);
        }
        GameAccount::factory()->sold()->create(['name' => 'Akun Terjual', 'price' => 500]);

        $this->get(route('account.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounts')
                ->has('accounts.data', 11)
                ->where('accounts.total', 11)
                ->where('availableCount', 10)
                ->where('accounts.data.0.name', 'Akun 1')
                ->where('accounts.data.0.isSold', false)
                ->where('accounts.data.10.name', 'Akun Terjual')
                ->where('accounts.data.10.isSold', true)
                ->where('accounts.data.10.url', route('account.show', GameAccount::where('name', 'Akun Terjual')->first()))
                ->missing('accounts.data.0.status'));
    }

    public function test_accounts_page_paginates_with_a_stable_order_and_sold_accounts_last(): void
    {
        // Harga sama semua: urutan antar halaman hanya stabil kalau ada tie-breaker `id`.
        foreach (range(1, 12) as $number) {
            GameAccount::factory()->create(['name' => "Akun {$number}", 'price' => 1000]);
        }
        GameAccount::factory()->sold()->create(['name' => 'Akun Terjual', 'price' => 500]);

        $this->get(route('account.index'))->assertInertia(fn (Assert $page) => $page
            ->has('accounts.data', 12)
            ->where('accounts.total', 13)
            ->where('accounts.currentPage', 1)
            ->where('accounts.lastPage', 2)
            ->where('accounts.data.0.name', 'Akun 1')
            ->where('accounts.data.11.name', 'Akun 12')
            ->where('accounts.prevUrl', null)
            ->where('accounts.nextUrl', route('account.index', ['halaman' => 2])));

        $this->get(route('account.index', ['halaman' => 2]))->assertInertia(fn (Assert $page) => $page
            ->has('accounts.data', 1)
            ->where('accounts.currentPage', 2)
            ->where('accounts.data.0.name', 'Akun Terjual')
            ->where('accounts.data.0.isSold', true)
            ->where('accounts.prevUrl', route('account.index', ['halaman' => 1]))
            ->where('accounts.nextUrl', null));
    }

    public function test_accounts_page_filters_by_game_and_paginates_the_filtered_list(): void
    {
        $mlbb = Game::factory()->create(['name' => 'Mobile Legends']);
        $freeFire = Game::factory()->create(['name' => 'Free Fire']);
        Game::factory()->create(['name' => 'Tanpa Akun']);
        GameAccount::factory()->count(13)->for($mlbb)->create();
        GameAccount::factory()->count(2)->for($freeFire)->create();
        GameAccount::factory()->sold()->for($freeFire)->create();
        GameAccount::factory()->for($freeFire)->create(['status' => AccountStatus::Disabled]);

        $this->get(route('account.index', ['game' => $mlbb->slug]))->assertInertia(fn (Assert $page) => $page
            ->where('activeGame', $mlbb->slug)
            ->has('accounts.data', 12)
            ->where('accounts.total', 13)
            ->where('accounts.nextUrl', route('account.index', ['game' => $mlbb->slug, 'halaman' => 2]))
            ->where('availableCount', 13)
            ->where('totalCount', 16)
            ->where('games', [
                ['slug' => $freeFire->slug, 'name' => 'Free Fire', 'count' => 3],
                ['slug' => $mlbb->slug, 'name' => 'Mobile Legends', 'count' => 13],
            ]));

        $this->get(route('account.index', ['game' => $freeFire->slug]))->assertInertia(fn (Assert $page) => $page
            ->has('accounts.data', 3)
            ->where('accounts.total', 3)
            ->where('accounts.lastPage', 1)
            ->where('availableCount', 2));
    }

    public function test_accounts_page_ignores_an_unknown_game_filter_and_clamps_an_out_of_range_page(): void
    {
        GameAccount::factory()->count(13)->create();

        $this->get(route('account.index', ['game' => 'tidak-ada']))->assertInertia(fn (Assert $page) => $page
            ->where('activeGame', null)
            ->where('accounts.total', 13));

        $this->get(route('account.index', ['halaman' => 99]))->assertInertia(fn (Assert $page) => $page
            ->where('accounts.currentPage', 2)
            ->has('accounts.data', 1));
    }

    public function test_game_page_paginates_accounts_without_calling_duitku(): void
    {
        Http::fake();
        $game = Game::factory()->create();
        GameAccount::factory()->count(13)->for($game)->create();
        GameAccount::factory()->sold()->for($game)->create();
        GameAccount::factory()->for($game)->create(['status' => AccountStatus::Disabled]);

        $this->get(route('game.show', $game))->assertInertia(fn (Assert $page) => $page
            ->has('accounts.data', 12)
            ->where('accounts.total', 14)
            ->where('accounts.available', 13)
            ->where('accounts.lastPage', 2)
            ->where('accounts.nextUrl', route('game.show', ['game' => $game, 'halaman' => 2])));

        $this->get(route('game.show', ['game' => $game, 'halaman' => 2]))->assertInertia(fn (Assert $page) => $page
            ->has('accounts.data', 2)
            ->where('accounts.currentPage', 2)
            ->where('accounts.data.1.isSold', true));

        Http::assertNothingSent();
    }

    public function test_account_page_shows_available_account_without_internal_fields(): void
    {
        $account = GameAccount::factory()->create(['name' => 'Akun Glory']);

        $this->get(route('account.show', $account))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account')
                ->where('account.name', 'Akun Glory')
                ->where('account.postedAt', $account->created_at->translatedFormat('d F Y'))
                ->missing('account.status'));
    }

    public function test_account_prices_include_discount_only_when_strike_price_is_higher(): void
    {
        $discounted = GameAccount::factory()->create(['price' => 75000, 'strike_price' => 100000]);
        $invalid = GameAccount::factory()->create(['price' => 75000, 'strike_price' => 70000]);
        $plain = GameAccount::factory()->create(['price' => 75000, 'strike_price' => null]);

        $this->get(route('account.show', $discounted))->assertInertia(fn (Assert $page) => $page
            ->where('account.price', Number::currency(75000, 'IDR', 'id'))
            ->where('account.strikePrice', Number::currency(100000, 'IDR', 'id'))
            ->where('account.discountPercent', 25));

        foreach ([$invalid, $plain] as $account) {
            $this->get(route('account.show', $account))->assertInertia(fn (Assert $page) => $page
                ->where('account.strikePrice', null)
                ->where('account.discountPercent', null));
        }

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('availableAccounts.0.discountPercent'));
    }

    public function test_account_page_renders_rich_public_info_sanitized_and_cards_get_plain_text(): void
    {
        $account = GameAccount::factory()->create(['public_info' => '<p><strong>Skin langka</strong></p><ul><li>Emblem max</li></ul><script>alert(1)</script>']);

        $this->get(route('account.show', $account))
            ->assertInertia(fn (Assert $page) => $page
                ->where('account.publicInfo', fn ($text) => str_contains($text, 'Skin langka') && ! str_contains($text, '<'))
                ->where('account.publicInfoHtml', fn ($html) => str_contains($html, '<strong>Skin langka</strong>') && str_contains($html, '<li>') && ! str_contains($html, '<script')));
    }

    public function test_account_page_keeps_line_breaks_of_legacy_plain_text_public_info(): void
    {
        $account = GameAccount::factory()->create(['public_info' => "Rank Mythic\n100 skin & emblem"]);

        $this->get(route('account.show', $account))
            ->assertInertia(fn (Assert $page) => $page->where('account.publicInfoHtml', "<p>Rank Mythic<br />\n100 skin &amp; emblem</p>"));
    }

    public function test_empty_rich_public_info_is_null(): void
    {
        $account = GameAccount::factory()->create(['public_info' => '<p></p>']);

        $this->get(route('account.show', $account))
            ->assertInertia(fn (Assert $page) => $page->where('account.publicInfo', null)->where('account.publicInfoHtml', null));
    }

    public function test_first_account_image_is_the_thumbnail_and_order_is_kept(): void
    {
        $account = GameAccount::factory()->create(['images' => ['game-accounts/images/b.webp', 'game-accounts/images/a.webp']]);

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('availableAccounts.0.photoUrl', Storage::disk('public')->url('game-accounts/images/b.webp')));

        $this->get(route('account.show', $account))
            ->assertInertia(fn (Assert $page) => $page->where('account.images', [
                Storage::disk('public')->url('game-accounts/images/b.webp'),
                Storage::disk('public')->url('game-accounts/images/a.webp'),
            ]));
    }

    public function test_sold_account_page_is_still_viewable_but_has_no_buy_link_and_disabled_is_not_found(): void
    {
        $this->get(route('account.show', GameAccount::factory()->sold()->create(['name' => 'Akun Terjual'])))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('account.name', 'Akun Terjual')
                ->where('account.isSold', true)
                ->where('account.whatsappUrl', null));
        $this->get(route('account.show', GameAccount::factory()->create(['status' => AccountStatus::Disabled])))->assertNotFound();
    }

    public function test_home_account_cards_link_to_account_page(): void
    {
        $account = GameAccount::factory()->for(Game::factory()->create(['is_active' => false]))->create();

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('availableAccounts.0.url', route('account.show', $account)));
    }

    public function test_game_page_has_no_payment_channels_until_a_product_is_chosen(): void
    {
        Http::fake();
        $game = Game::factory()->create();

        $this->get(route('game.show', $game))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('paymentChannels', [])
                ->where('checkoutUrl', route('checkout.store', $game)));

        Http::assertNothingSent();
    }

    public function test_game_page_lists_payment_channels_with_fee_and_total_for_chosen_topup(): void
    {
        config(['services.duitku.merchant_code' => 'D1234', 'services.duitku.api_key' => 'key', 'services.duitku.sandbox' => true]);
        Http::fake(['*/paymentmethod/getpaymentmethod' => Http::response([
            'responseCode' => '00',
            'paymentFee' => [['paymentMethod' => 'SP', 'paymentName' => 'ShopeePay QRIS', 'paymentImage' => 'https://img.test/sp.png', 'totalFee' => '630']],
        ])]);
        $game = Game::factory()->create();
        $product = Product::factory()->for($game)->create(['price' => 9000]);

        $this->get(route('game.show', [$game, 'product' => $product->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('paymentChannels', 1)
                ->where('paymentChannels.0.code', 'SP')
                ->where('paymentChannels.0.group', 'QRIS')
                ->where('paymentChannels.0.fee', Number::currency(630, 'IDR', 'id'))
                ->where('paymentChannels.0.total', Number::currency(9630, 'IDR', 'id')));

        Http::assertSent(fn ($request): bool => $request['amount'] === 9000);
    }

    public function test_game_page_offers_no_payment_for_foreign_products(): void
    {
        Http::fake();
        $game = Game::factory()->create();
        $foreign = Product::factory()->create();

        $this->get(route('game.show', [$game, 'product' => $foreign->id]))
            ->assertInertia(fn (Assert $page) => $page->where('paymentChannels', []));

        Http::assertNothingSent();
    }

    public function test_game_page_props_never_expose_internal_product_columns(): void
    {
        $game = Game::factory()->create();
        Product::factory()->for($game)->create([
            'base_price' => 11111,
            'supplier_sku' => 'SECRET-SKU-123',
        ]);

        $response = $this->get(route('game.show', $game))->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->missing('products.0.base_price')
            ->missing('products.0.supplier_sku'));
        $response->assertDontSee('SECRET-SKU-123');
    }

    public function test_game_page_requests_zone_id_only_when_required(): void
    {
        $withZone = Game::factory()->withZone()->create();
        $withoutZone = Game::factory()->create();

        $this->get(route('game.show', $withZone))
            ->assertInertia(fn (Assert $page) => $page->where('game.requiresZoneId', true)->where('game.zoneIdLabel', 'Zone ID'));
        $this->get(route('game.show', $withoutZone))
            ->assertInertia(fn (Assert $page) => $page->where('game.requiresZoneId', false));
    }

    public function test_invoice_shows_payment_method_code_with_its_type(): void
    {
        $order = Order::factory()->create(['payment_method' => 'SP']);

        $this->get(route('invoice.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('order.paymentMethod', 'SP (QRIS)'));
    }

    public function test_invoice_shows_own_qris_image_only_while_pending(): void
    {
        $order = Order::factory()->create(['payment_method' => 'SP', 'payment_code' => '00020101021226610016ID.CO.SHOPEE.WWW']);

        $this->get(route('invoice.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('order.payment.qrImage', fn (string $image) => str_starts_with($image, 'data:image/svg+xml;base64,')));

        $order->update(['status' => OrderStatus::Paid]);

        $this->get(route('invoice.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('order.payment', null));
    }

    public function test_invoice_payment_has_seconds_left_computed_on_the_server(): void
    {
        $this->travelTo('2026-12-16 10:00:00');
        $order = Order::factory()->create(['expired_at' => now()->addMinutes(15)]);

        $this->get(route('invoice.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('order.payment.secondsLeft', 900));

        $this->travel(16)->minutes();

        $this->get(route('invoice.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('order.payment.secondsLeft', 0));

        $order->update(['expired_at' => null]);

        $this->get(route('invoice.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('order.payment.secondsLeft', null));
    }

    public function test_qris_download_is_a_white_background_png_attachment(): void
    {
        $order = Order::factory()->create(['payment_method' => 'SP', 'payment_code' => '00020101021226610016ID.CO.SHOPEE.WWW']);

        $response = $this->get(route('invoice.qris', $order))->assertOk();

        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="QRIS-'.$order->invoice.'.png"', $response->headers->get('Content-Disposition'));

        $image = imagecreatefromstring($response->getContent());
        $this->assertNotFalse($image);
        // Pojok kiri atas = quiet zone: putih penuh, tidak transparan (galeri HP menampilkan transparan sebagai hitam).
        $this->assertSame(0xFFFFFF, imagecolorat($image, 0, 0));
    }

    public function test_qris_download_is_not_found_unless_a_pending_qris_order(): void
    {
        $virtualAccount = Order::factory()->create(['payment_method' => 'BC', 'payment_code' => '8808123456789']);
        $noCode = Order::factory()->create(['payment_method' => 'SP', 'payment_code' => null]);
        $paid = Order::factory()->create(['payment_method' => 'SP', 'payment_code' => '00020101021226610016ID.CO.SHOPEE.WWW', 'status' => OrderStatus::Paid]);

        foreach ([$virtualAccount, $noCode, $paid] as $order) {
            $this->get(route('invoice.qris', $order))->assertNotFound();
        }
    }

    public function test_invoice_marks_final_status_so_page_stops_polling(): void
    {
        $order = Order::factory()->create();

        $this->get(route('invoice.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('order.status.isFinal', false));

        $order->update(['status' => OrderStatus::Expired]);

        $this->get(route('invoice.show', $order))
            ->assertInertia(fn (Assert $page) => $page->where('order.status.isFinal', true));
    }

    public function test_invoice_has_no_qr_image_for_virtual_account(): void
    {
        $order = Order::factory()->create(['payment_method' => 'BC', 'payment_code' => '8808123456789']);

        $this->get(route('invoice.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('order.payment.qrImage', null)->where('order.payment.code', '8808123456789'));
    }

    public function test_home_flash_sale_lists_only_switched_on_active_products_and_available_accounts(): void
    {
        $flashProduct = Product::factory()->create(['name' => 'Flash 86', 'price' => 20000, 'strike_price' => 25000, 'is_flash_sale' => true]);
        Product::factory()->create(['name' => 'Biasa', 'price' => 1000, 'is_flash_sale' => false]);
        Product::factory()->create(['name' => 'Flash Nonaktif', 'is_active' => false, 'is_flash_sale' => true]);
        $flashAccount = GameAccount::factory()->create(['name' => 'Akun Flash', 'price' => 80000, 'strike_price' => 100000, 'is_flash_sale' => true]);
        GameAccount::factory()->sold()->create(['is_flash_sale' => true]);
        GameAccount::factory()->create(['is_flash_sale' => false]);

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->has('flashSaleItems', 2)
            ->where('flashSaleItems.0.kind', 'product')
            ->where('flashSaleItems.0.name', 'Flash 86')
            ->where('flashSaleItems.0.price', Number::currency(20000, 'IDR', 'id'))
            ->where('flashSaleItems.0.strikePrice', Number::currency(25000, 'IDR', 'id'))
            ->where('flashSaleItems.0.discountPercent', 20)
            ->where('flashSaleItems.0.url', route('game.show', ['game' => $flashProduct->game, 'product' => $flashProduct->id]))
            ->missing('flashSaleItems.0.base_price')
            ->where('flashSaleItems.1.kind', 'account')
            ->where('flashSaleItems.1.name', 'Akun Flash')
            ->where('flashSaleItems.1.price', Number::currency(80000, 'IDR', 'id'))
            ->where('flashSaleItems.1.strikePrice', Number::currency(100000, 'IDR', 'id'))
            ->where('flashSaleItems.1.isFlashSale', true)
            ->where('flashSaleItems.1.url', route('account.show', $flashAccount)));
    }

    public function test_home_flash_sale_is_empty_when_no_item_is_switched_on(): void
    {
        Product::factory()->create(['price' => 20000, 'strike_price' => 25000]);

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('flashSaleItems', []));
    }

    public function test_game_and_account_pages_mark_flash_sale_items(): void
    {
        $game = Game::factory()->create();
        Product::factory()->for($game)->create(['is_flash_sale' => true]);
        $account = GameAccount::factory()->create(['is_flash_sale' => true]);

        $this->get(route('game.show', $game))->assertInertia(fn (Assert $page) => $page->where('products.0.isFlashSale', true));
        $this->get(route('account.show', $account))->assertInertia(fn (Assert $page) => $page->where('account.isFlashSale', true));
    }
}
