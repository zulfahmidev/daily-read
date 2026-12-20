<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Emails are compared in lowercase from now on (register, login, owner sync). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('users')->get(['id', 'email']) as $user) {
            $normalized = mb_strtolower(trim($user->email));

            if ($normalized === $user->email) {
                continue;
            }

            $taken = DB::table('users')->where('email', $normalized)->where('id', '!=', $user->id)->exists();

            if (! $taken) {
                DB::table('users')->where('id', $user->id)->update(['email' => $normalized]);
            }
        }
    }

    public function down(): void
    {
        // Lowercasing is not reversible; nothing to do.
    }
};
