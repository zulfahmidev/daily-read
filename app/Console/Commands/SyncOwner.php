<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SyncOwner extends Command
{
    protected $signature = 'owner:sync';

    protected $description = 'Create or update the single owner account from OWNER_EMAIL / OWNER_PASSWORD';

    public function handle(): int
    {
        $email = config('app.owner.email');
        $password = config('app.owner.password');

        if (blank($email) || blank($password)) {
            $this->warn('OWNER_EMAIL or OWNER_PASSWORD is not set; skipping owner sync.');

            return self::SUCCESS;
        }

        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists || ! Hash::check($password, $user->password)) {
            $user->forceFill([
                'name' => $user->name ?: 'Owner',
                'password' => Hash::make($password),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        // Only one account may exist: drop any previous owner.
        User::whereKeyNot($user->getKey())->delete();

        $this->info("Owner account ready: {$email}");

        return self::SUCCESS;
    }
}
