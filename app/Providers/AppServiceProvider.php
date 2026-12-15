<?php

namespace App\Providers;

use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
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
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Vite::prefetch(concurrency: 3);

        // Superadmin implicitly passes RBAC ability gates without bypassing model-specific Policies.
        Gate::before(function (User $user, string $ability, array $arguments = []) {
            if ($arguments !== []) {
                return null;
            }

            try {
                app(RolePermissionService::class)->ensureBootstrapped();
            } catch (\Throwable) {
                // Ignore if database is not yet available
            }

            return RolePermissionService::isSuperAdmin($user) ? true : null;
        });
    }
}
