<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Payment;
use App\Observers\PaymentObserver;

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
        // Register custom middleware aliases
        $this->app->make(\Illuminate\Routing\Router::class)->aliasMiddleware('admin', \App\Http\Middleware\AdminMiddleware::class);

        // Register model observers
        if (class_exists(Payment::class) && class_exists(PaymentObserver::class)) {
            Payment::observe(PaymentObserver::class);
        }
    }
}
