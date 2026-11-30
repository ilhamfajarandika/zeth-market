<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'logoUrl' => asset('images/logo.png'),
            'auth' => [
                'user' => $user ? [
                    'name' => $user->name,
                    'email' => $user->email,
                ] : null,
            ],
            'links' => [
                'home' => route('home'),
                'invoiceBase' => url('invoice'),
                'invoiceLookup' => route('invoice.lookup'),
                'orders' => route('orders.index'),
                'login' => route('login'),
                'register' => route('register'),
                'logout' => route('logout'),
                'whatsapp' => $this->adminWhatsappUrl(),
            ],
        ];
    }

    private function adminWhatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number', '')) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits;
    }
}
