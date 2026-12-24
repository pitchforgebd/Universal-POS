<?php

namespace App\Providers;

use App\Utils\SaasAccess;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Laravel\Passport\Passport;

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

        // checked by the PasswordRules middleware and the password reset form
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // API tokens. Without these lines a token would stay valid for a year.
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(14));
        Passport::personalAccessTokensExpireIn(now()->addDays(90));
        Passport::tokensCan([
            'profile' => 'See who you are',
        ]);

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
