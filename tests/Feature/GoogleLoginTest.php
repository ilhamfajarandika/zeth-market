<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['inertia.ssr.enabled' => false]);
    }

    private function fakeGoogleUser(array $overrides = [], bool $emailVerified = true): GoogleUser
    {
        $attributes = [
            'id' => 'google-123',
            'name' => 'Sari Gamer',
            'email' => 'sari@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/sari',
            ...$overrides,
        ];

        $user = (new GoogleUser)
            ->setRaw(['sub' => $attributes['id'], 'email_verified' => $emailVerified])
            ->map($attributes);

        Socialite::fake('google', $user);

        return $user;
    }

    public function test_redirect_goes_to_google(): void
    {
        config(['services.google.client_id' => 'test-client-id', 'services.google.client_secret' => 'test-secret']);

        $response = $this->get(route('login.google'));

        $response->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/', $response->headers->get('Location'));
    }

    public function test_google_button_is_shown_only_when_client_credentials_are_set(): void
    {
        foreach (['login', 'register'] as $page) {
            config(['services.google.client_id' => 'test-client-id', 'services.google.client_secret' => 'test-secret']);
            $this->get(route($page))->assertInertia(fn (Assert $inertia) => $inertia->where('googleEnabled', true));

            foreach ([['', 'test-secret'], ['test-client-id', null], [null, null]] as [$clientId, $clientSecret]) {
                config(['services.google.client_id' => $clientId, 'services.google.client_secret' => $clientSecret]);
                $this->get(route($page))->assertInertia(fn (Assert $inertia) => $inertia->where('googleEnabled', false));
            }
        }
    }

    public function test_redirect_is_not_found_when_google_is_not_configured(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get(route('login.google'))->assertNotFound();
    }

    public function test_new_google_user_must_fill_whatsapp_before_account_is_created(): void
    {
        $this->fakeGoogleUser();

        $this->get(route('login.google.callback'))
            ->assertRedirect(route('register.google'))
            ->assertSessionHas('google_registration.email', 'sari@gmail.com');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        $this->get(route('register.google'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/RegisterGoogle')
                ->where('name', 'Sari Gamer')
                ->where('email', 'sari@gmail.com')
                ->where('avatarUrl', 'https://lh3.googleusercontent.com/a/sari')
                ->missing('googleId')
                ->missing('google_id'));

        // Masuk dengan Google lagi sebelum mengisi WA: tetap ke halaman isi WA, akun belum dibuat.
        $this->get(route('login.google.callback'))->assertRedirect(route('register.google'));
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_register_page_without_pending_session_redirects_to_login(): void
    {
        $this->get(route('register.google'))->assertRedirect(route('login'));
        $this->post(route('register.google.store'), ['whatsapp' => '081234567890'])->assertRedirect(route('login'));

        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_register_requires_a_valid_unique_whatsapp(): void
    {
        $this->fakeGoogleUser();
        $this->get(route('login.google.callback'));

        $this->post(route('register.google.store'), [])->assertSessionHasErrors('whatsapp');
        $this->post(route('register.google.store'), ['whatsapp' => 'abc'])->assertSessionHasErrors('whatsapp');

        User::factory()->create(['whatsapp' => '081234567890']);
        $this->post(route('register.google.store'), ['whatsapp' => '+6281234567890'])->assertSessionHasErrors('whatsapp');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'sari@gmail.com']);
    }

    public function test_google_register_creates_member_from_session_data_only(): void
    {
        $this->fakeGoogleUser();
        $this->get(route('login.google.callback'));

        $this->post(route('register.google.store'), [
            'whatsapp' => '62 812 9999 0000',
            'email' => 'attacker@example.com',
            'google_id' => 'other-id',
            'role' => 'admin',
        ])->assertRedirect(route('home'))
            ->assertSessionMissing('google_registration');

        $user = User::query()->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('sari@gmail.com', $user->email);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/a/sari', $user->avatar_url);
        $this->assertSame('081299990000', $user->whatsapp);
        $this->assertSame(UserRole::Member, $user->role);

        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatarUrl', 'https://lh3.googleusercontent.com/a/sari'));
    }

    public function test_form_account_cannot_login_with_google_and_is_not_linked(): void
    {
        $user = User::factory()->create(['email' => 'sari@gmail.com', 'password' => 'secret123']);
        $this->fakeGoogleUser();

        $this->get(route('login.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['google' => 'Email ini terdaftar dengan password. Silakan masuk pakai email dan password.'])
            ->assertSessionMissing('google_registration');

        $this->assertGuest();
        $user->refresh();
        $this->assertNull($user->google_id);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_google_account_cannot_login_with_email_and_password(): void
    {
        User::factory()->create(['email' => 'sari@gmail.com', 'google_id' => 'google-123', 'password' => 'secret123']);

        $this->post(route('login.store'), ['email' => 'sari@gmail.com', 'password' => 'secret123'])
            ->assertSessionHasErrors(['email' => 'Akun ini terdaftar dengan Google. Silakan masuk dengan Google.']);

        $this->assertGuest();
    }

    public function test_returning_google_user_logs_in_and_avatar_is_refreshed(): void
    {
        $user = User::factory()->create([
            'email' => 'sari@gmail.com',
            'google_id' => 'google-123',
            'avatar_url' => 'https://lh3.googleusercontent.com/a/old',
        ]);
        $this->fakeGoogleUser(['avatar' => 'https://lh3.googleusercontent.com/a/new-photo']);

        $this->get(route('login.google.callback'))->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('https://lh3.googleusercontent.com/a/new-photo', $user->refresh()->avatar_url);
    }

    public function test_returning_google_user_is_found_by_google_id_even_after_email_change(): void
    {
        $user = User::factory()->create(['email' => 'lama@gmail.com', 'google_id' => 'google-123']);
        $this->fakeGoogleUser(['email' => 'baru@gmail.com']);

        $this->get(route('login.google.callback'))->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_cannot_login_with_google(): void
    {
        User::factory()->create(['email' => 'sari@gmail.com', 'role' => UserRole::Admin]);
        $this->fakeGoogleUser();

        $this->get(route('login.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $this->fakeGoogleUser(emailVerified: false);

        $this->get(route('login.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google')
            ->assertSessionMissing('google_registration');

        $this->assertGuest();
    }

    public function test_email_linked_to_another_google_account_is_rejected(): void
    {
        User::factory()->create(['email' => 'sari@gmail.com', 'google_id' => 'google-lain']);
        $this->fakeGoogleUser();

        $this->get(route('login.google.callback'))->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_non_google_user_has_null_avatar_prop(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.avatarUrl', null));
    }

    public function test_authenticated_user_cannot_open_google_routes(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('login.google'))->assertRedirect();
        $this->get(route('register.google'))->assertRedirect();
        $this->assertStringNotContainsString('accounts.google.com', (string) $this->get(route('login.google'))->headers->get('Location'));
    }
}
