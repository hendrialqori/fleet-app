<?php

namespace App\Providers;

use App\Models\Driver;
use App\Support\DriverToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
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
        if (str_starts_with(config('app.url'), 'https://')) {
            // URL::forceScheme('https');
        }

        $this->registerDriverGuard();
    }

    /**
     * Guard "driver" (lihat config/auth.php): driver diambil dari token JWT di header
     * Authorization. Driver yang dinonaktifkan langsung ditolak walau tokennya belum kedaluwarsa.
     */
    private function registerDriverGuard(): void
    {
        Auth::viaRequest('driver-jwt', function (Request $request) {
            $driverId = $request->bearerToken() ? DriverToken::driverId($request->bearerToken()) : null;
            $driver = $driverId ? Driver::find($driverId) : null;

            return $driver?->isVerified() ? $driver : null;
        });
    }
}
