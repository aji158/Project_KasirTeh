<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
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
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        $paksaHttpsJikaPerlu = static function (Request $request): void {
            $forwardedProto = strtolower(trim(explode(',', (string) $request->header('X-Forwarded-Proto', ''))[0]));

            if (config('app.env') === 'production' || $request->isSecure() || $forwardedProto === 'https') {
                URL::forceScheme('https');
            }
        };

        if (! $this->app->runningInConsole()) {
            $paksaHttpsJikaPerlu(request());
        }

        Event::listen(RouteMatched::class, static function (RouteMatched $event) use ($paksaHttpsJikaPerlu): void {
            $paksaHttpsJikaPerlu($event->request);
        });
    }
}
