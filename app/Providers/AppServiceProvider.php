<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Cek nickname memakai kuota Melo dan membuka nama pemain. Batas per menit meredam lonjakan, batas per jam
        // meredam penebakan ID pelan-pelan. Kunci `by` harus beda per batas, kalau sama hitungannya tercampur.
        RateLimiter::for('nickname', fn (Request $request): array => [
            Limit::perMinute(10)->by('minute:'.$request->ip()),
            Limit::perHour(30)->by('hour:'.$request->ip()),
        ]);
    }
}
