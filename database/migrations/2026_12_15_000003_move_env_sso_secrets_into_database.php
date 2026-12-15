<?php

use App\Models\UniversitySystem;
use App\Support\Audit;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Secrets now live only in the database (Admin → System Directory), so generating or removing one never
     * conflicts with a forgotten .env entry. Copies each CPSU_SYSTEM_SSO_SECRETS entry into its system once;
     * a secret already saved in the admin wins. After this, the .env line is no longer read.
     */
    public function up(): void
    {
        foreach ((array) config('cpsu.system_sso_secrets') as $code => $secret) {
            UniversitySystem::whereRaw('upper(code) = ?', [strtoupper((string) $code)])->get()
                ->filter(fn (UniversitySystem $system) => blank($system->sso_secret))
                ->each(function (UniversitySystem $system) use ($secret) {
                    $system->forceFill(['sso_secret' => $secret])->save();
                    Audit::log('system.sso_secret_moved_from_env', $system, ['code' => $system->code]); // never the secret
                });
        }
    }

    public function down(): void
    {
        // Nothing to undo: the .env values are untouched.
    }
};
