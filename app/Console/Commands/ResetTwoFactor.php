<?php

namespace App\Console\Commands;

use App\User;
use App\Utils\TwoFactor;
use Illuminate\Console\Command;

/** For someone who lost both the phone and the recovery codes. */
class ResetTwoFactor extends Command
{
    protected $signature = 'pos:reset-two-factor {username}';

    protected $description = 'Turn off two-step login for one user';

    public function handle()
    {
        $user = User::where('username', $this->argument('username'))->first();
        if (! $user) {
            $this->error('No user with that username.');

            return 1;
        }
        TwoFactor::turnOff($user);
        $this->info('Two-step login is off for '.$user->username.'. Console users set it up again at the next login.');

        return 0;
    }
}
