<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        $this->app['auth']->viaRequest('api', function ($request) {
            if ($request->input('api_token')) {
                return User::where('api_token', $request->input('api_token'))->first();
            }
        });

        // Read all: hanya admin dan editor
        Gate::define('read-all-orders', function (User $user) {
            return $user->isAdmin() || $user->isEditor();
        });

        // Create: hanya admin dan editor
        Gate::define('create-order', function (User $user) {
            return $user->isAdmin() || $user->isEditor();
        });

        // Read detail, update, delete: admin semua order,
        // editor hanya order miliknya (user_id sama dengan id yang login)
        foreach (['read-order', 'update-order', 'delete-order'] as $ability) {
            Gate::define($ability, function (User $user, Order $order) {
                return $user->isAdmin()
                    || ($user->isEditor() && $order->user_id == $user->id);
            });
        }
        Gate::define('read-all-as-admin', function (User $user) {
            return $user->isAdmin();
        });
    }
}