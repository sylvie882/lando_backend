<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

use App\Models\Category;
use App\Policies\CategoryPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */


    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
        Category::class => CategoryPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Define admin gate - this is what 'can:admin' middleware checks
        Gate::define('admin', function ($user) {
            return $user->isAdmin(); // Uses your User model's isAdmin() method
        });

        // Define deliveryStaff gate
        Gate::define('deliveryStaff', function ($user) {
            return $user->isDeliveryStaff();
        });

        // Define vendor gate
        Gate::define('vendor', function ($user) {
            return $user->isVendor();
        });

        // Optional: Customer gate if needed
        Gate::define('customer', function ($user) {
            return $user->isCustomer();
        });

        // Super admin gate (if you have super_admin role)
        Gate::define('super_admin', function ($user) {
            return $user->role === 'super_admin';
        });
    }
}