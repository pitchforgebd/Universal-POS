<?php

namespace Tests;

use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (test)';
        parent::setUp();
    }

    /** Before the transaction starts: never touch a real database. */
    protected function setUpTraits()
    {
        if (DB::connection()->getDatabaseName() !== 'universalpos_test') {
            exit("Tests only run on the universalpos_test database. See tests/README.md\n");
        }

        return parent::setUpTraits();
    }

    /** Admin of a shop that has products and a running plan. */
    protected function shopAdmin(): User
    {
        $owners = $this->ownerNames();

        return User::where('user_type', 'user')->whereNotIn('username', $owners)->get()
            ->first(fn ($u) => $u->hasRole('Admin#'.$u->business_id)) ?? $this->markTestSkipped('No shop admin in the test database');
    }

    protected function owner(): User
    {
        return User::whereIn('username', $this->ownerNames())->firstOrFail();
    }

    /** The owner with two-step login already set up, as the console demands. */
    protected function consoleOwner(): User
    {
        $owner = $this->owner();
        \App\Utils\TwoFactor::turnOn($owner, \App\Utils\TwoFactor::newSecret());

        return $owner->fresh();
    }

    private function ownerNames(): array
    {
        return array_map('trim', explode(',', (string) config('constants.administrator_usernames')));
    }

    /** A second shop user in another business, with admin rights there. */
    protected function otherShopAdmin(): User
    {
        $business_id = $this->owner()->business_id;
        $user = User::create(['user_type' => 'user', 'first_name' => 'Other', 'username' => 'other_shop_'.uniqid(), 'password' => bcrypt('Other-pass-123'), 'business_id' => $business_id, 'status' => 'active', 'allow_login' => 1, 'language' => 'en']);
        $user->assignRole('Admin#'.$business_id);

        return $user;
    }
}
