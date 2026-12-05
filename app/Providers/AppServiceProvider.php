<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Only proxies named in the environment may set X-Forwarded-* headers;
        // trusting everyone would let a client spoof its IP past rate limits.
        // Read through config so it survives `config:cache`.
        TrustProxies::at(config('boda.trusted_proxies'));

        // One listener covers the storefront and the admin panel.
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        // Half-finished admin uploads stay private; only saved images become public.
        config(['livewire.temporary_file_upload.disk' => 'local']);

        // Blocks migrate:fresh, db:wipe and friends against live data.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
