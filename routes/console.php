<?php

use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use App\Support\SsoSigner;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Accounts come from Google + HRIS with the "employee" role only; this grants the first super-admin.
Artisan::command('cpsu:make-super-admin {email}', function (string $email) {
    $user = User::where('email', strtolower(trim($email)))->first();
    $role = Role::where('slug', Role::SUPER_ADMIN)->first();

    if (! $user || ! $role) {
        $this->error($user ? 'Roles are not seeded: run php artisan db:seed --class=RolesAndPermissionsSeeder' : 'No account with that email. Sign in with Google once first.');

        return 1;
    }

    $user->roles()->syncWithoutDetaching([$role->id]);
    Audit::log('user.super_admin_granted', $user, ['source' => 'console']);
    $this->info("{$user->email} is now a super administrator.");

    return 0;
})->purpose('Grant the super-admin role to an existing account');

// One key for every system: systems get only the public key (safe to share), so none holds a secret.
Artisan::command('cpsu:sso-keys {--force : Replace the existing key; every system must then get the new public key}', function () {
    if (SsoSigner::available() && ! $this->option('force')) {
        $this->info('A key already exists. Public key for CPSU_ONE_PUBLIC_KEY:');
        $this->line((string) SsoSigner::publicKey());

        return 0;
    }

    $public = SsoSigner::generate();
    Audit::log('sso.key_generated', null, ['replaced' => (bool) $this->option('force')]);
    $this->info('New key saved to '.SsoSigner::path().' (keep it private, back it up). Public key for CPSU_ONE_PUBLIC_KEY:');
    $this->line($public);

    return 0;
})->purpose('Create CPSU ONE\'s one-click sign-in key, or show its public key');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Suspended in HRIS => deactivated here within the hour (needs the cron in docs/13).
Schedule::command('hris:sync')->hourly()->withoutOverlapping();
