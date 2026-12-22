<?php

namespace App\Http\Controllers;

use App\Http\Requests\FaceImageRequest;
use App\Integrations\FaceId\FaceIdService;
use App\Models\FaceEnrollment;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Sign-in by face alone: the login page sends one camera frame at a time, FaceID finds who it is (1:N identify),
 * and a match signs that employee in. FaceID has no liveness check, so a photo of an employee could pass:
 * accounts with any administrator permission are refused, and the whole feature is off unless CPSU_FACE_LOGIN=true.
 */
class FaceLoginController extends Controller
{
    public function __construct(private FaceIdService $faceId) {}

    public static function enabled(): bool
    {
        return (bool) config('cpsu.auth.face_login_enabled') && app(FaceIdService::class)->configured();
    }

    public function __invoke(FaceImageRequest $request): JsonResponse
    {
        abort_unless(self::enabled(), 404);

        $data = $this->faceId->identify([$request->file('image')]);
        $personId = ($data['matched'] ?? false) ? ($data['person_id'] ?? null) : null;

        // Nobody known in this frame: a normal answer while the page keeps sending frames, not an error.
        if (! is_string($personId) || $personId === '') {
            return response()->json(['matched' => false]);
        }

        // Only consent given in CPSU ONE (and not withdrawn) counts, never a FaceID record alone.
        $enrollment = FaceEnrollment::query()
            ->where('person_id', $personId)
            ->whereNotNull('consented_at')
            ->whereNull('withdrawn_at')
            ->first();

        // FaceID kept the face but its answer to registration was lost (timeout): it matched, so record it now.
        if ($enrollment !== null && $enrollment->registered_at === null) {
            $enrollment->update(['registered_at' => now()]);
        }

        $user = $enrollment?->user;

        $refusal = match (true) {
            $user === null => 'Your face is not registered in CPSU ONE. Sign in another way, then register it on the Scan page.',
            ! $user->isActive() => 'This account is not active. Contact the CPSU ONE administrators.',
            $user->isSuperAdmin() || $user->permissionSlugs() !== [] => 'Administrator accounts cannot sign in with a face. Use Google or your password.',
            default => null,
        };

        if ($refusal !== null) {
            Audit::log('auth.face_login_refused', $user, ['person_id' => $personId]);

            return response()->json(['matched' => false, 'refused' => true, 'message' => $refusal], 403);
        }

        try {
            Auth::login($user); // the Login listener asks HRIS too and signs a suspended employee straight back out
        } catch (ValidationException $e) {
            Audit::log('auth.face_login_refused', $user, ['person_id' => $personId, 'reason' => 'hris']);

            return response()->json(['matched' => false, 'refused' => true, 'message' => collect($e->errors())->flatten()->first()], 403);
        }

        $request->session()->regenerate();
        Audit::log('auth.face_login', $user, ['score' => $data['score'] ?? null]);

        return response()->json([
            'matched' => true,
            'redirect' => $request->session()->pull('url.intended', route('dashboard')),
        ]);
    }
}
