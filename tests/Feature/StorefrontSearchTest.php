<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Number;
use Tests\TestCase;

class StorefrontSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_games_products_and_available_accounts(): void
    {
        $mlbb = Game::factory()->create(['name' => 'Mobile Legends', 'publisher' => 'Moonton']);
        $freeFire = Game::factory()->create(['name' => 'Free Fire', 'publisher' => 'Garena']);
        $mlbbDiamonds = Product::factory()->for($mlbb)->create(['name' => '86 Diamonds', 'price' => 20000]);
        Product::factory()->for($freeFire)->create(['name' => '70 Diamonds']);
        Product::factory()->for($mlbb)->create(['name' => '172 Diamonds', 'is_active' => false]);
        $account = GameAccount::factory()->for($mlbb)->create(['name' => 'Akun Mythic #1']);
        GameAccount::factory()->for($mlbb)->sold()->create(['name' => 'Akun Mythic #2']);

        $this->getJson(route('search', ['q' => 'mobile']))
            ->assertOk()
            ->assertJsonPath('games.0.slug', $mlbb->slug)
            ->assertJsonCount(1, 'games')
            ->assertJsonPath('products.0.name', '86 Diamonds')
            ->assertJsonPath('products.0.gameName', 'Mobile Legends')
            ->assertJsonPath('products.0.price', Number::currency(20000, 'IDR', 'id'))
            ->assertJsonPath('products.0.url', route('game.show', ['game' => $mlbb, 'product' => $mlbbDiamonds->id]))
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('accounts.0.url', route('account.show', $account))
            ->assertJsonCount(1, 'accounts');
    }

    public function test_every_word_must_match_item_or_game_name(): void
    {
        $mlbb = Game::factory()->create(['name' => 'Mobile Legends']);
        Product::factory()->for($mlbb)->create(['name' => '86 Diamonds']);
        Product::factory()->for($mlbb)->create(['name' => 'Weekly Diamond Pass']);
        Product::factory()->for(Game::factory()->create(['name' => 'Free Fire']))->create(['name' => '86 Diamonds']);

        $this->getJson(route('search', ['q' => 'mobile 86']))
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.gameName', 'Mobile Legends');

        $this->getJson(route('search', ['q' => 'diamond']))->assertJsonCount(3, 'products');
    }

    public function test_hidden_games_and_their_items_are_not_suggested(): void
    {
        $inactiveGame = Game::factory()->create(['name' => 'Genshin Impact', 'is_active' => false]);
        Product::factory()->for($inactiveGame)->create(['name' => 'Genesis Crystal']);
        Game::factory()->for(Category::factory()->create(['is_active' => false]))->create(['name' => 'Genshin Hidden']);

        $this->getJson(route('search', ['q' => 'gen']))
            ->assertJsonCount(0, 'games')
            ->assertJsonCount(0, 'products');
    }

    public function test_like_wildcards_do_not_match_everything(): void
    {
        Game::factory()->create(['name' => 'Mobile Legends']);

        $this->getJson(route('search', ['q' => '%']))->assertJsonCount(0, 'games');
    }

    public function test_search_route_is_exposed_to_vue_through_ziggy(): void
    {
        $this->assertContains('search', config('ziggy.only'));
    }

    public function test_query_is_required_and_limited(): void
    {
        $this->getJson(route('search'))->assertUnprocessable();
        $this->getJson(route('search', ['q' => str_repeat('a', 51)]))->assertUnprocessable();
    }
}
