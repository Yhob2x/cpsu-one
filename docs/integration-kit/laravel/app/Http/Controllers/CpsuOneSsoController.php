<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * CPSU ONE sign-in: checks the signed link CPSU ONE sends and logs the employee in.
 * Link: ?email=<lowercased email>&timestamp=<unix seconds>&sso_token=<hex HMAC-SHA256 of "email|timestamp">
 */
class CpsuOneSsoController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'timestamp' => ['required', 'integer'],
            'sso_token' => ['required', 'string', 'size:64'],
        ]);

        $email = Str::lower($data['email']);
        $secret = (string) config('services.cpsu_one.secret');

        $valid = strlen($secret) >= 32
            && abs(now()->timestamp - (int) $data['timestamp']) <= 60                                        // expires after 60 s
            && hash_equals(hash_hmac('sha256', $email.'|'.$data['timestamp'], $secret), $data['sso_token']) // signed by CPSU ONE
            && Cache::add('cpsu-one-sso:'.$data['sso_token'], true, now()->addMinutes(2));                  // usable once

        // Existing accounts only. Add this system's own "active" check here if it has one.
        $user = $valid ? User::where('email', $email)->first() : null;

        if (! $user) {
            Log::warning('cpsu-one-sso.rejected', ['ip' => $request->ip()]); // never log the token

            return redirect()->route('login')->withErrors([
                'email' => 'This sign-in link has expired or your account is not registered here. Open the system again from CPSU ONE.',
            ]);
        }

        // Someone else signed in on this browser: switch to the CPSU ONE user.
        if (Auth::check() && Auth::id() !== $user->getKey()) {
            Auth::logout();
            $request->session()->invalidate();
        }

        Auth::login($user);
        $request->session()->regenerate();
        Log::info('cpsu-one-sso.login', ['user_id' => $user->getKey()]);

        return redirect()->intended('/'); // the redirect also removes the token from the address bar
    }
}
