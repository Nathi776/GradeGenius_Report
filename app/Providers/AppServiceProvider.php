<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\ParentChildPolicy;
use App\Services\Whatsapp\LogWhatsappSender;
use App\Services\Whatsapp\WhatsappSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(WhatsappSender::class, fn (): WhatsappSender => match (config('services.whatsapp.driver')) {
            'log' => new LogWhatsappSender,
            default => throw new InvalidArgumentException('Unknown WhatsApp driver.'),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, ParentChildPolicy::class);

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(5)->by(
                strtolower((string) $request->input('email')).'|'.$request->ip()
            );
        });
    }
}
