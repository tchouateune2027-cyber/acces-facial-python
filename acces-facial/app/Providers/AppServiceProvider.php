<?php

namespace App\Providers;

use App\Services\NetworkResolver;
use Illuminate\Support\Facades\View;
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
        $resolver = new NetworkResolver();
        $network = $resolver->resolve(request());

        View::share('NETWORK', $network);
    }
}
