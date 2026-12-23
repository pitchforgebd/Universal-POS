<?php

namespace App\Providers;

use App\Utils\SaasAccess;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Gate::before(function ($user, $ability) {
            if (in_array($ability, ['backup', 'manage_modules'])) {
                if (SaasAccess::isOwner($user)) {
                    return true;
                }
            } elseif ($ability == 'superadmin') {
                // the owner, and staff added under System > Staff (see SaasAccess for what they may open)
                if (SaasAccess::can($user, '')) {
                    return true;
                }
            } elseif (strpos($ability, 'saas.') === 0) {
                return SaasAccess::can($user, substr($ability, 5));
            } else {
                if ($user->hasRole('Admin#'.$user->business_id)) {
                    return true;
                }
            }
        });
    }
}
