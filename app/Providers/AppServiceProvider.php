<?php

namespace App\Providers;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Policies\AbsensiPolicy;
use App\Policies\KelasPolicy;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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
        Carbon::setLocale('id');
        Paginator::useBootstrapFour();

        Gate::policy(Kelas::class, KelasPolicy::class);
        Gate::policy(Absensi::class, AbsensiPolicy::class);
    }
}
