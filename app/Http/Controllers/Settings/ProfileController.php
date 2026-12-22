<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Integrations\FaceId\FaceIdService;
use App\Integrations\Hris\HrisClient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Read-only: shows only what HRIS holds about the employee (docs/cpsu-hris-data.md, "Employee fields"). */
class ProfileController extends Controller
{
    private const FIELDS = ['id', 'fullname', 'campus', 'office', 'account_status', 'org_email', 'gender'];

    public function edit(Request $request, HrisClient $hris): Response
    {
        $user = $request->user()->load('employeeProfile');
        $record = null;
        $source = 'unlinked';

        if ($user->hris_employee_id !== null) {
            try {
                $record = array_intersect_key($hris->employee((int) $user->hris_employee_id), array_flip(self::FIELDS));
                $source = 'live';
            } catch (Throwable $e) {
                Log::warning('HRIS profile lookup failed', ['error' => $e::class, 'message' => $e->getMessage()]);

                // Last copy the sync or sign-in saved from HRIS; status and gender are not kept locally.
                $record = [
                    'id' => $user->hris_employee_id,
                    'fullname' => $user->name,
                    'campus' => $user->employeeProfile?->campus,
                    'office' => $user->employeeProfile?->office,
                    'org_email' => $user->email,
                ];
                $source = 'saved';
            }
        }

        return Inertia::render('settings/Profile', [
            'hris' => $record === null ? null : array_merge(array_fill_keys(self::FIELDS, null), $record),
            'source' => $source,
            'status' => $request->session()->get('status'),
            'face' => self::faceStatus($request->user()),
        ]);
    }

    /**
     * The "Face sign-in" card: registered on the Scan page and not withdrawn.
     *
     * @return array{enabled: bool, registered: bool, registered_at: string|null}
     */
    private static function faceStatus(User $user): array
    {
        $enrollment = $user->faceEnrollment;
        $registered = $enrollment !== null && $enrollment->registered_at !== null && $enrollment->withdrawn_at === null;

        return [
            'enabled' => app(FaceIdService::class)->configured(),
            'registered' => $registered,
            'registered_at' => $registered ? $enrollment->registered_at->toIso8601String() : null,
        ];
    }

    /** The employee's own HRIS photo (saved by sign-in and hris:sync); only ever their own. */
    public function photo(Request $request): StreamedResponse
    {
        $path = $request->user()->employeeProfile?->photo_path;
        abort_unless($path !== null && Storage::disk('local')->exists($path), 404);

        // The URL carries the photo's hash (avatarUrl), so a changed photo gets a new URL and this can be cached long.
        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=2592000',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** For the top bar's avatar; null shows the initials. */
    public static function avatarUrl(?User $user): ?string
    {
        $path = $user?->employeeProfile?->photo_path;

        return $path === null ? null : route('profile.photo', ['v' => pathinfo($path, PATHINFO_FILENAME)]);
    }
}
