<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Routes Exposed to the Storefront
    |--------------------------------------------------------------------------
    |
    | `@routes` prints route names and URIs in the page source, so only the
    | storefront routes used by the Vue pages are listed. Admin (Filament),
    | webhook and Livewire routes stay hidden.
    |
    */

    'only' => [
        'home',
        'game.index',
        'game.show',
        'account.index',
        'checkout.store',
        'nickname.check',
        'invoice.show',
        'cek-pesanan',
        'cek-pesanan.find',
        'invoice.qris',
        'search',
        'member.index',
        'orders.index',
        'login',
        'login.store',
        'register',
        'register.store',
        'login.google',
        'register.google.store',
        'logout',
    ],

    /*
    | The route() function ships in the Vite bundle (`ziggy-js`), so `@routes`
    | only prints the route list.
    */

    'skip-route-function' => true,

];
