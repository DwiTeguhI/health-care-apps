<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\ServiceProvider;

use Illuminate\Support\Facades\Gate;
use App\Models\User;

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
        config(['app.locale' => 'id']);
        Carbon::setLocale('id');
        date_default_timezone_set('Asia/Jakarta');

        Gate::define('manage-departments', function (User $user) {
            return in_array($user->role, ['superadmin', 'admin']);
        });

        Gate::define('manage-catalog', function (User $user) {
            return in_array($user->role, ['superadmin', 'admin']);
        });

        Gate::define('manage-schedules', function (User $user) {
            return in_array($user->role, ['superadmin', 'admin']);
        });

        Gate::define('manage-employees', function (User $user) {
            return $user->role === 'superadmin';
        });

        Gate::define('view-employees', function (User $user) {
            return in_array($user->role, ['superadmin', 'admin']);
        });

        Gate::define('view-inventory', function (User $user) {
            return in_array($user->role, ['superadmin', 'admin', 'doctor', 'nurse']);
        });

        Gate::define('view-reports', function (User $user) {
            return in_array($user->role, ['superadmin', 'admin', 'doctor', 'nurse']);
        });
    }
}
