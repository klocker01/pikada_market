<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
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
        // Strict mode outside production (local + tests). It turns silent
        // mistakes into errors:
        //  - lazy loading in loops (the "N+1 queries" problem; Django's fix
        //    is select_related/prefetch_related, ours is ->with()),
        //  - reading an attribute the query didn't select,
        //  - mass-assigning a field that is not #[Fillable].
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
