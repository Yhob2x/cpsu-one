<?php

namespace App\Http\Controllers;

use App\Integrations\Hris\HrisPhoto;
use App\Models\Role;
use App\Models\User;
use App\Services\HrisEmployeeCheck;
use App\Support\Audit;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

/**
 * Google Workspace sign-in. The Google session it leaves in the browser is what lets the other
 * CPSU systems (which also use Google login) sign the employee in without a password.
 */
class GoogleLoginController extends Controller
{
    public function redirect(): SymfonyRedirect
    {
        abort_unless(self::enabled(), 404);

        // hd only narrows Google's account chooser; the callback checks the domain again.
        return $this->google()->with(['hd' => config('cpsu.institutional_email_domain')])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        try {
            $google = $this->google()->user();
        } catch (InvalidStateException|ClientException) {
            return $this->fail('Google sign-in was cancelled or expired. Please try again.');
        }

        $email = Str::lower((string) $google->getEmail());
        $domain = Str::lower((string) config('cpsu.institutional_email_domain'));

        $verified = $google instanceof GoogleUser && ($google->getRaw()['email_verified'] ?? false) === true;

        if (! $verified || ! Str::endsWith($email, '@'.$domain)) {
            return $this->fail('Use your institutional Google account.');
        }

        // HRIS decides who is an employee; refused (or unreachable) means no sign-in.
        $check = app(HrisEmployeeCheck::class)->check($email);

        if (! $check['allowed']) {
            return $this->fail(HrisEmployeeCheck::message($check['reason']));
        }

        $hrisId = (int) $check['data']['id'];

        // Matched by HRIS id, else linked once by email; HRIS allowed this person, so a missing account is created.
        $user = User::where('hris_employee_id', $hrisId)->first()
            ?? User::where('email', $email)->first();

        if ($user && $user->hris_employee_id !== null && (int) $user->hris_employee_id !== $hrisId) {
            Log::warning('Google sign-in refused: email is linked to another HRIS employee', ['user_id' => $user->id, 'hris_employee_id' => $hrisId]);

            return $this->fail('This account is linked to a different HRIS record. Contact the CPSU ONE administrators.');
        }

        $user ??= $this->createFromHris($check['data'], $email);

        if (! $user->isActive()) {
            return $this->fail('Your CPSU ONE account is deactivated. Contact the CPSU ONE administrators.');
        }

        // Name and email follow HRIS; roles and permissions are untouched. HRIS matched this email, so it is the org email.
        $user->update(['hris_employee_id' => $hrisId, 'name' => $check['data']['fullname'] ?: $user->name, 'email' => User::where('email', $email)->whereKeyNot($user->id)->exists() ? $user->email : $email]);
        $this->refreshUnits($user, $check['data']);

        // No "remember me" cookie: the session ends when the browser closes (session.expire_on_close).
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function google(): GoogleProvider
    {
        $provider = Socialite::driver('google');
        abort_unless($provider instanceof GoogleProvider, 500);

        return $provider;
    }

    public static function enabled(): bool
    {
        return config('cpsu.sso.enabled') && filled(config('cpsu.institutional_email_domain'));
    }

    /**
     * Real-time part of the HRIS sync: the campus and office shown on the profile are what HRIS reports now.
     *
     * @param  array<string, mixed>  $hris  the check-email data block
     */
    private function refreshUnits(User $user, array $hris): void
    {
        $old = $user->employeeProfile?->photo_path;
        $photo = HrisPhoto::save((int) $hris['id'], $hris['image'] ?? null);

        $user->employeeProfile()->updateOrCreate([], [
            'campus' => $hris['campus'] ?? null,
            'office' => $hris['office'] ?? null,
            'photo_path' => $photo,
        ] + ($user->employeeProfile ? [] : ['employee_number' => 'HRIS-'.$hris['id']]));

        if ($old !== $photo) {
            HrisPhoto::delete($old);
        }
    }

    /** @param  array<string, mixed>  $hris  the check-email data block */
    private function createFromHris(array $hris, string $email): User
    {
        $user = DB::transaction(function () use ($hris, $email) {
            // Random password nobody knows: this person signs in with Google (or sets one via "Forgot password").
            $user = User::create([
                'name' => $hris['fullname'] ?: $email, 'email' => $email,
                'hris_employee_id' => (int) $hris['id'], 'password' => Str::password(40),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save(); // Google and HRIS both vouched for this address
            $user->employeeProfile()->create(['employee_number' => 'HRIS-'.$hris['id']]);
            $user->roles()->sync(Role::where('slug', 'employee')->pluck('id'));

            return $user;
        });

        Audit::log('user.created_from_hris', $user, ['hris_employee_id' => (int) $hris['id']]);

        return $user;
    }

    private function fail(string $message): RedirectResponse
    {
        // Toast: the login form does not show errors from a redirect it did not submit.
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
