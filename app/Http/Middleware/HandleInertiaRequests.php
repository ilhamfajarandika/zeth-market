<?php

namespace App\Http\Middleware;

use App\Models\Contact;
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
                    'whatsapp' => $user->whatsapp,
                    'avatarUrl' => $user->avatar_url,
                ] : null,
            ],
            'links' => fn (): array => [
                'home' => route('home'),
                'invoiceBase' => url('invoice'),
                'orders' => route('orders.index'),
                'login' => route('login'),
                'register' => route('register'),
                'logout' => route('logout'),
                'whatsapp' => ($digits = Contact::adminWhatsappDigits()) ? 'https://wa.me/'.$digits : null,
            ],
            'contacts' => fn (): array => $this->contacts(),
        ];
    }

    /**
     * Kontak aktif untuk footer storefront. Kontak dengan isian tidak valid (data lama) dilewati.
     *
     * @return list<array{type: string, typeLabel: string, label: string, url: string}>
     */
    private function contacts(): array
    {
        return Contact::query()->active()->get()
            ->map(fn (Contact $contact): array => [
                'type' => $contact->type->value,
                'typeLabel' => $contact->type->getLabel(),
                'label' => $contact->label ?: $contact->value,
                'url' => $contact->url(),
            ])
            ->filter(fn (array $contact): bool => $contact['url'] !== null)
            ->values()
            ->all();
    }
}
