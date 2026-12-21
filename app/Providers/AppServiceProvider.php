<?php

namespace App\Providers;

use App\Integrations\FaceId\FaceIdService;
use App\Models\LoginLog;
use App\Models\User;
use App\Services\HrisEmployeeCheck;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Reads services.faceid.* on every call, so one instance is safe.
        $this->app->singleton(FaceIdService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureLoginAudit();
    }

    /** Every permission slug (e.g. "systems.manage") is a gate ability: use can:/authorize() everywhere. */
    protected function configureAuthorization(): void
    {
        Gate::before(fn (User $user, string $ability) => $user->hasPermission($ability) ?: null);
    }

    protected function configureLoginAudit(): void
    {
        $record = fn (string $event, mixed $userId, ?string $email) => LoginLog::create([
            'user_id' => $userId,
            'email' => $email,
            'event' => $event,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 512),
        ]);

        // Real-time HRIS check on every password or passkey sign-in (Google sign-in already asked HRIS).
        // A suspended, unknown or unverifiable employee is signed straight back out.
        Event::listen(function (Login $event) {
            if (! $event->user instanceof User || request()->routeIs('google.callback')) {
                return;
            }

            $refusal = app(HrisEmployeeCheck::class)->refusalFor($event->user);
            if ($refusal !== null) {
                Auth::guard($event->guard)->logout();

                throw ValidationException::withMessages(['email' => $refusal]);
            }
        });

        Event::listen(function (Login $event) use ($record) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
                $record('login', $event->user->id, $event->user->email);
            }
        });

        Event::listen(function (Logout $event) use ($record) {
            if ($event->user instanceof User) {
                $record('logout', $event->user->id, $event->user->email);
            }
        });

        // Only the attempted email is stored, never the password.
        Event::listen(fn (Failed $event) => $record(
            'failed',
            $event->user?->getAuthIdentifier(),
            isset($event->credentials['email']) ? (string) $event->credentials['email'] : null,
        ));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /** The browser `passwordrules` hint matching Password::defaults() above (Laravel 12 has no toPasswordRulesString()). */
    public static function passwordRulesHint(): string
    {
        return app()->isProduction()
            ? 'minlength: 12; required: lower; required: upper; required: digit; required: special;'
            : 'minlength: 8;';
    }
}
