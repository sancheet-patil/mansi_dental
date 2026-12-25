<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('user:create {email} {name=Admin}', function ($email, $name) {
    $password = $this->secret('Password (min 8 characters)');
    if (strlen((string) $password) < 8) {
        return $this->error('Password must be at least 8 characters.');
    }
    $user = \App\Models\User::updateOrCreate(
        ['email' => $email],
        // The live users table has a NOT NULL "role" column (1 = admin).
        ['name' => $name, 'role' => 1, 'password' => \Illuminate\Support\Facades\Hash::make($password)]
    );
    $this->info(($user->wasRecentlyCreated ? 'Created' : 'Updated password for')." user {$email}");
})->purpose('Create a login user, or reset an existing user\'s password');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
