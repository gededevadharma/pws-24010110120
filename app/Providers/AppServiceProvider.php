<?php

namespace App\Providers;

use App\Models\User;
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
        // Hanya admin yang boleh menambah, mengubah, dan menghapus province
        Gate::define('manage-provinces', fn (User $user) => $user->isAdmin());

        // Admin dan operator boleh menambah, mengubah, dan menghapus city dan district
        Gate::define('manage-regions', fn (User $user) => $user->isAdmin() || $user->isOperator());

        // Hanya admin yang boleh memulihkan city dan district yang terhapus
        Gate::define('restore-regions', fn (User $user) => $user->isAdmin());
    }
}
