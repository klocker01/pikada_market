<?php

namespace App\Providers;

use App\Payments\PaymentGateway;
use App\Payments\SimulatedPaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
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
        // "When a class asks for a PaymentGateway, give it the simulated one."
        // Switching to a real provider = changing this one line.
        $this->app->bind(PaymentGateway::class, SimulatedPaymentGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Strict mode outside production (local + tests). It turns silent
        // mistakes into errors:
        //  - lazy loading in loops (the "N+1 queries" problem; Django's fix
        //    is select_related/prefetch_related, ours is ->with()),
        //  - reading an attribute the query didn't select,
        //  - mass-assigning a field that is not #[Fillable].
        Model::shouldBeStrict(! $this->app->isProduction());

        $this->configureRateLimits();
    }

    /**
     * Named rate limits, used in routes as ->middleware('throttle:login').
     * Going over a limit answers 429 "Too Many Requests" with a Retry-After header.
     */
    private function configureRateLimits(): void
    {
        // Login: 5 tries per minute per email address. This protects each
        // account from password guessing even if the attacker changes IP.
        // Plus 20 per minute per IP against trying many accounts.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login-email:'.self::emailOf($request)),
            Limit::perMinute(20)->by('login-ip:'.$request->ip()),
        ]);

        // Checkout: 10 attempts per minute per user. Together with the cart
        // limits (20 lines x 5 keys) this stops a script from emptying the
        // stock in seconds.
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by('checkout-user:'.$request->user()?->id));

        // Registration: 10 new accounts per minute per IP.
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(10)->by('register-ip:'.$request->ip()));
    }

    private static function emailOf(Request $request): string
    {
        $email = $request->input('email');

        return is_string($email) ? Str::lower(trim($email)) : '';
    }
}
