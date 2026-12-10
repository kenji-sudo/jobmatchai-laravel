<?php

namespace App\Providers;

use App\Services\Auth\CSharpPasswordHasher;
use App\Services\Auth\CSharpUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CSharpPasswordHasher::class);
    }

    public function boot(): void
    {
        Auth::provider('csharp', fn ($app, array $config) => new CSharpUserProvider(
            $app['hash'], $config['model'], $app->make(CSharpPasswordHasher::class)));

        // Same limits as the C# system: 30 sign-in/registration requests per minute per address,
        // 90 workflow writes per minute per account, 10 assistant messages per minute per account.
        RateLimiter::for('authentication', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
        RateLimiter::for('workflow', fn (Request $r) => Limit::perMinute(90)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('chat', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));

        View::composer('*', function ($view) {
            $view->with('authUser', Auth::user());
        });
    }
}
