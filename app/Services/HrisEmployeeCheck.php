<?php

namespace App\Services;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Http;

class HrisEmployeeCheck
{
    /** @return array{allowed: bool, reason: ?string, data: ?array<string, mixed>} */
    public function check(string $email): array
    {
        try {
            $result = Http::withToken(config('services.hris.token'))
                ->acceptJson()
                ->timeout(10)
                ->post(config('services.hris.url').'/v1/employees/check-email', ['org_email' => $email])
                ->throw()
                ->json();
        } catch (\Throwable $e) {
            report($e);

            // HRIS can't be reached: never let the person in unchecked.
            return ['allowed' => false, 'reason' => 'unavailable', 'data' => null];
        }

        return ($result['allowed'] ?? false) === true
            ? $result
            : ['allowed' => false, 'reason' => $result['reason'] ?? 'unavailable', 'data' => null];
    }

    /**
     * Real-time check for a sign-in that did not go through Google (password, passkey).
     * Returns null when the person may continue, else the message to show.
     * Accounts not linked to HRIS (service or demo accounts) are not HRIS employees and are not checked.
     */
    public function refusalFor(User $user): ?string
    {
        if ($user->hris_employee_id === null) {
            return null;
        }

        $check = $this->check($user->email);
        if ($check['allowed'] && (int) ($check['data']['id'] ?? 0) === (int) $user->hris_employee_id) {
            return null;
        }

        if ($check['reason'] === 'suspended' && $user->isActive()) {
            // Same outcome as the hourly sync, just sooner: the account stays off until an admin reactivates it.
            $user->forceFill(['status' => 'inactive'])->save();
            Audit::log('user.hris_suspended', $user, ['source' => 'sign-in']);
        }

        return self::message($check['allowed'] ? 'not_found' : $check['reason']);
    }

    public static function message(?string $reason): string
    {
        return match ($reason) {
            'suspended' => 'Your HRIS account is suspended. Please contact HR.',
            'duplicate_email' => 'Your email is on more than one HRIS record. Please contact HR.',
            'unavailable' => 'HRIS cannot be reached right now. Please try again.',
            default => 'Your email is not registered in HRIS. Please contact HR.',
        };
    }
}
