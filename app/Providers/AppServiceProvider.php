<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Admin and Staff can create and edit
        Gate::define('manage-records', fn (User $user) =>
            in_array($user->role, ['admin', 'staff'], true));

        // Only Admin can delete
        Gate::define('delete-records', fn (User $user) =>
            $user->role === 'admin');

        // Only Admin can approve or reject events
        Gate::define('review-events', fn (User $user) =>
            $user->role === 'admin');
    }
}