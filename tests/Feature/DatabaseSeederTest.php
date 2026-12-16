<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_seeds_initial_catalog_and_admin_idempotently(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('banners/banner1.webp', 'banner-1');
        Storage::disk('public')->put('banners/banner2.webp', 'banner-2');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertSame(1, User::count());
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('password', $admin->password));

        $this->assertSame(3, Category::count());
        $this->assertSame(17, Game::count());
        $this->assertSame(42, Product::count());
        $this->assertSame(12, GameAccount::count());
        $this->assertSame(2, Banner::count());

        $mlbb = Game::query()->where('slug', 'mobile-legends')->firstOrFail();
        $this->assertTrue($mlbb->requires_zone_id);
        $this->assertSame('^\d{6,12}$', $mlbb->user_id_regex);
        $this->assertSame('^\d{3,6}$', $mlbb->zone_id_regex);

        $genshin = Game::query()->where('slug', 'genshin-impact')->firstOrFail();
        $this->assertTrue($genshin->requires_zone_id);
        $this->assertSame('Server', $genshin->zone_id_label);
        $this->assertNull($genshin->zone_id_regex);

        $steam = Game::query()->where('slug', 'steam-wallet')->firstOrFail();
        $this->assertFalse($steam->requires_zone_id);
        $this->assertNull($steam->user_id_regex);

        $product = Product::query()->where('supplier_sku', 'ML86')->firstOrFail();
        $this->assertSame('melo', $product->supplier);
        $this->assertSame((int) round(19000 * 1.05), $product->price);

        $this->assertSame(
            12,
            GameAccount::query()->where('status', AccountStatus::Available)->count(),
        );
    }

    public function test_database_seeder_does_not_depend_on_model_factories_or_faker(): void
    {
        $source = file_get_contents(database_path('seeders/DatabaseSeeder.php'));

        $this->assertIsString($source);
        $this->assertStringNotContainsString('::factory(', $source);
        $this->assertStringNotContainsString('fake(', $source);
    }
}
