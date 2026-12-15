<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleRegisterRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class CustomerAuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login', ['googleEnabled' => $this->googleConfigured()]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        // Akun yang daftar lewat Google hanya masuk lewat Google (password-nya acak, tidak diketahui pemilik).
        if (User::query()->where('email', $credentials['email'])->whereNotNull('google_id')->exists()) {
            return back()
                ->withErrors(['email' => 'Akun ini terdaftar dengan Google. Silakan masuk dengan Google.'])
                ->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register', ['googleEnabled' => $this->googleConfigured()]);
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'whatsapp' => $validated['whatsapp'],
            'password' => $validated['password'],
            'role' => UserRole::Member,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function redirectToGoogle(): SymfonyRedirectResponse
    {
        abort_unless($this->googleConfigured(), 404);

        return Socialite::driver('google')->redirect();
    }

    /**
     * Hanya akun yang daftar lewat Google (dicari lewat google_id) yang bisa masuk di sini.
     * Email yang sudah terdaftar lewat form tidak disambungkan: akun itu masuk pakai email + password.
     * Akun baru belum dibuat: profil Google disimpan di session sampai user mengisi nomor WhatsApp di registerGoogle().
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->googleFailed('Gagal masuk dengan Google. Silakan coba lagi.');
        }

        $email = Str::lower((string) $googleUser->getEmail());

        if ($email === '' || ($googleUser->user['email_verified'] ?? false) !== true) {
            return $this->googleFailed('Email Google kamu belum terverifikasi.');
        }

        $user = User::query()->where('google_id', $googleUser->getId())->first();

        if ($user === null) {
            $registeredByEmail = User::query()->where('email', $email)->first();

            if ($registeredByEmail?->role === UserRole::Admin) {
                return $this->googleFailed('Akun admin masuk lewat panel admin.');
            }

            if ($registeredByEmail !== null) {
                return $this->googleFailed($registeredByEmail->google_id === null
                    ? 'Email ini terdaftar dengan password. Silakan masuk pakai email dan password.'
                    : 'Email ini sudah tersambung ke akun Google lain.');
            }

            $request->session()->put('google_registration', [
                'google_id' => (string) $googleUser->getId(),
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'avatar_url' => $googleUser->getAvatar(),
            ]);

            return redirect()->route('register.google');
        }

        if ($user->role === UserRole::Admin) {
            return $this->googleFailed('Akun admin masuk lewat panel admin.');
        }

        $user->forceFill(['avatar_url' => $googleUser->getAvatar()])->save();

        $request->session()->forget('google_registration');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function showGoogleRegister(Request $request): Response|RedirectResponse
    {
        $pending = $request->session()->get('google_registration');

        if ($pending === null) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/RegisterGoogle', [
            'name' => $pending['name'],
            'email' => $pending['email'],
            'avatarUrl' => $pending['avatar_url'],
        ]);
    }

    /**
     * Identitas dari session (bukan input user); hanya nomor WhatsApp yang berasal dari form.
     */
    public function registerGoogle(GoogleRegisterRequest $request): RedirectResponse
    {
        $pending = $request->session()->get('google_registration');

        if ($pending === null) {
            return redirect()->route('login');
        }

        // Email/akun Google bisa saja sudah terdaftar dari tab lain sejak callback.
        $alreadyRegistered = User::query()
            ->where('google_id', $pending['google_id'])
            ->orWhere('email', $pending['email'])
            ->exists();

        if ($alreadyRegistered) {
            $request->session()->forget('google_registration');

            return $this->googleFailed('Akun ini sudah terdaftar. Silakan masuk lagi dengan Google.');
        }

        $user = User::create([
            'name' => $pending['name'],
            'email' => $pending['email'],
            'google_id' => $pending['google_id'],
            'avatar_url' => $pending['avatar_url'],
            'whatsapp' => $request->validated('whatsapp'),
            'password' => Str::random(40),
            'role' => UserRole::Member,
        ]);

        $request->session()->forget('google_registration');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    /** Tombol Google hanya tampil bila GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET sudah diisi di .env. */
    private function googleConfigured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function googleFailed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
