<?php

namespace App\Providers;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Policies\AbsensiPolicy;
use App\Policies\KelasPolicy;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Carbon::setLocale('id');
        Paginator::useBootstrapFour();

        Gate::policy(Kelas::class, KelasPolicy::class);
        Gate::policy(Absensi::class, AbsensiPolicy::class);

        RateLimiter::for('login', function (Request $request) {
            $identifier = Str::transliterate(Str::lower(trim((string) (
                $request->input('login') ?? $request->input('email') ?? $request->input('username') ?? ''
            ))));

            return Limit::perMinute(5)
                ->by($identifier . '|' . $request->ip())
                ->response(function (Request $request, array $headers) {
                    $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));
                    $pesan = __('auth.throttle', [
                        'seconds' => $seconds,
                        'minutes' => (int) ceil($seconds / 60),
                    ]);

                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => $pesan,
                            'errors' => ['login' => [$pesan]],
                        ], 429, $headers);
                    }

                    return redirect()
                        ->route('login')
                        ->withInput($request->only('login', 'username', 'email'))
                        ->withErrors(['login' => $pesan]);
                });
        });
    }
}
