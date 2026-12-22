<?php

namespace App\Http\Controllers;

use App\Http\Requests\FaceEnrollRequest;
use App\Http\Requests\FaceImageRequest;
use App\Integrations\FaceId\FaceIdException;
use App\Integrations\FaceId\FaceIdService;
use App\Models\FaceEnrollment;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * The signed-in employee's own face (Scan page → Face): register with consent, verify 1:1, status, delete.
 * The browser posts pictures here; only this server talks to FaceID, so the API key never leaves it.
 * FaceID person_id = the employee ID (EMP0463), never a name or email.
 */
class FaceIdController extends Controller
{
    public function __construct(private FaceIdService $faceId) {}

    public function status(Request $request): JsonResponse
    {
        $personId = $this->personId($request->user());

        try {
            $remote = $this->faceId->status($personId);
        } catch (FaceIdException $e) {
            if ($e->errorCode !== 'person_not_found') {
                throw $e;
            }
            $remote = ['registered' => false];
        }

        return response()->json([
            'registered' => (bool) ($remote['registered'] ?? false),
            'samples' => $remote['samples'] ?? null,
            'registered_at' => $remote['registered_at'] ?? null,
            'last_verified_at' => $remote['last_verified_at'] ?? null,
            'consented_at' => $request->user()->faceEnrollment?->consented_at,
        ]);
    }

    /** Instant feedback before a picture is kept for registration. A picture without exactly one face is not ok. */
    public function qualityCheck(FaceImageRequest $request): JsonResponse
    {
        $this->personId($request->user());
        $data = $this->faceId->qualityCheck($request->file('image'), $request->input('pose'));

        $faces = (int) ($data['faces'] ?? 0);
        $quality = (array) ($data['quality'] ?? []);
        $issues = array_values(array_filter((array) ($quality['issues'] ?? []), 'is_string'));
        $ok = $faces === 1 && ($quality['ok'] ?? true) !== false && $issues === [];

        return response()->json([
            'ok' => $ok,
            'faces' => $faces,
            'issues' => $issues,
            'message' => match (true) {
                $faces === 0 => 'No face found. Face the camera in good light.',
                $faces > 1 => 'More than one face is in view. Make sure only you are in the picture.',
                ! $ok => 'Picture quality is too low ('.implode(', ', $issues ?: ['unclear']).'). Try again.',
                default => 'Looks good.',
            },
        ]);
    }

    /** Consent is saved first, then consent=yes goes to FaceID with the pictures. Re-registering replaces the template. */
    public function enroll(FaceEnrollRequest $request): JsonResponse
    {
        $user = $request->user();
        $personId = $this->personId($user);

        $enrollment = $user->faceEnrollment()->updateOrCreate([], [
            'person_id' => $personId,
            'consented_at' => now(),
            'consent_method' => FaceEnrollment::CONSENT_METHOD,
            'withdrawn_at' => null,
        ]);

        $images = array_values($request->file('images'));
        $poses = array_values((array) $request->input('poses', []));
        try {
            $data = $this->registerOrReplace($personId, $images, $poses);
        } catch (FaceIdException $e) {
            // The same face is stored under another ID (a test or leftover record): free it, then register again.
            if ($e->errorCode !== 'duplicate_face' || ! $this->releaseLeftoverFace($user, $personId, $images[0])) {
                throw $e;
            }
            $data = $this->registerOrReplace($personId, $images, $poses);
        }

        $enrollment->update(['registered_at' => now(), 'samples' => (int) ($data['samples'] ?? count($images))]);

        return response()->json(['registered' => true, 'samples' => $enrollment->samples], 201);
    }

    /** 1:1: does this frame show the signed-in employee? A non-match is a normal answer, not an error. */
    public function verify(FaceImageRequest $request): JsonResponse
    {
        $data = $this->faceId->verify($this->personId($request->user()), [$request->file('image')]);

        return response()->json([
            'matched' => (bool) ($data['matched'] ?? false),
            'score' => $data['score'] ?? null,
            'threshold' => $data['threshold'] ?? null,
            'reason' => $data['reason'] ?? null,
        ]);
    }

    /** Deletes the face template in FaceID (which also withdraws consent there) and records the withdrawal. */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        try {
            $this->faceId->delete($this->personId($user));
        } catch (FaceIdException $e) {
            if ($e->errorCode !== 'person_not_found') {
                throw $e;
            }
        }

        $user->faceEnrollment?->update(['registered_at' => null, 'samples' => null, 'withdrawn_at' => now()]);

        return response()->json(['registered' => false]);
    }

    /**
     * Registers the face, or replaces this employee's earlier face when registering again.
     *
     * @param  list<UploadedFile>  $images
     * @param  list<string>  $poses
     * @return array<string, mixed>
     */
    private function registerOrReplace(string $personId, array $images, array $poses): array
    {
        try {
            return $this->faceId->register($personId, $images, $poses);
        } catch (FaceIdException $e) {
            if ($e->errorCode !== 'already_registered') {
                throw $e;
            }

            return $this->faceId->replace($personId, $images, $poses);
        }
    }

    /**
     * FaceID refused the face as a duplicate: find which ID holds it. If no other active CPSU ONE employee owns that
     * ID (a test or leftover record, unusable for sign-in here anyway), delete it so this employee can register.
     * Another employee's registered face is never touched.
     */
    private function releaseLeftoverFace(User $user, string $personId, UploadedFile $image): bool
    {
        $match = $this->faceId->identify([$image]);
        $other = ($match['matched'] ?? false) ? ($match['person_id'] ?? null) : null;

        if (! is_string($other) || $other === '' || $other === $personId) {
            return false;
        }

        $owner = FaceEnrollment::query()
            ->where('person_id', $other)
            ->whereNull('withdrawn_at')
            ->where('user_id', '!=', $user->id)
            ->exists();
        if ($owner) {
            return false;
        }

        try {
            $this->faceId->delete($other);
        } catch (FaceIdException $e) {
            if ($e->errorCode !== 'person_not_found') {
                throw $e;
            }
        }
        Audit::log('face.leftover_removed', $user, ['removed_person_id' => $other, 'person_id' => $personId]);

        return true;
    }

    private function personId(User $user): string
    {
        abort_if($user->hris_employee_id === null, 422,
            'Your account is not linked to an HRIS record yet, so it has no employee ID for face registration.');

        return EmployeeQrController::employeeId((int) $user->hris_employee_id);
    }
}
