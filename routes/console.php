<?php

use App\Models\Role;
use App\Models\User;
use App\Services\PushNotifier;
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

// New HRIS announcement => push notification within five minutes (to employees who turned notifications on).
Schedule::command('hris:notify')->everyFiveMinutes()->withoutOverlapping();

// Checks delivery end to end: the employee must have turned notifications on (Updates page) on a device.
Artisan::command('push:test {email}', function (string $email, PushNotifier $push) {
    $user = User::where('email', $email)->first();
    if (! $user) {
        $this->error("No account for {$email}.");

        return 1;
    }
    if (! PushNotifier::enabled()) {
        $this->error('Push notifications are off: this server could not create its keys (see storage/logs; Windows needs OPENSSL_CONF).');

        return 1;
    }
    $sent = $push->send($user->pushSubscriptions()->get(), [
        'title' => 'CPSU ONE notifications are working',
        'body' => 'You will be notified here when HRIS posts a new announcement.',
        'url' => url('/announcements'),
        'tag' => 'push-test',
    ]);
    $this->info("Sent to {$sent} device(s).");

    return 0;
})->purpose('Send a test notification to an employee\'s devices');
