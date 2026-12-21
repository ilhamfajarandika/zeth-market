<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['inertia.ssr.enabled' => false]);
    }

    public function test_guest_can_view_login_and_register_pages(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));

        $this->get(route('register'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
    }

    public function test_customer_can_register_and_always_gets_member_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Budi Gamer',
            'email' => 'budi@example.com',
            'whatsapp' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame(UserRole::Member, $user->role);
        $this->assertSame('081234567890', $user->whatsapp);
    }

    public function test_customer_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'secret123',
        ]);

        $this->post(route('login.store'), [
            'email' => 'member@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => 'member@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.name', $user->name)
                ->where('auth.user.email', $user->email)
                ->missing('auth.user.role')
                ->missing('auth.user.balance'));

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_logged_in_user_whatsapp_is_shared_for_the_checkout_form(): void
    {
        $user = User::factory()->create(['whatsapp' => '081234567890']);

        $this->actingAs($user)->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.whatsapp', '081234567890'));

        $this->post(route('logout'));
        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user', null));
    }

    public function test_register_requires_every_field_and_a_valid_unique_whatsapp(): void
    {
        $this->post(route('register.store'), [])
            ->assertSessionHasErrors(['name', 'email', 'whatsapp', 'password']);

        $payload = [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post(route('register.store'), [...$payload, 'whatsapp' => '12345'])->assertSessionHasErrors('whatsapp');

        User::factory()->create(['whatsapp' => '081234567890']);

        // Nomor sama dengan format lain tetap dianggap terdaftar.
        $this->post(route('register.store'), [...$payload, 'whatsapp' => '6281234567890'])
            ->assertSessionHasErrors(['whatsapp' => 'Nomor WhatsApp ini sudah terdaftar.']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'budi@example.com']);
    }

    public function test_registered_whatsapp_is_normalized(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'whatsapp' => '+62 812-3456-7890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', ['email' => 'budi@example.com', 'whatsapp' => '081234567890']);
    }

    public function test_authenticated_customer_is_redirected_from_guest_auth_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('login'))->assertRedirect();
        $this->actingAs($user)->get(route('register'))->assertRedirect();
    }
}
