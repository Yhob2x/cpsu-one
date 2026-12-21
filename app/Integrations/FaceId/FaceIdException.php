<?php

namespace App\Integrations\FaceId;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A FaceID failure, carrying the API's error.code (e.g. face_not_detected) and meta.request_id for support.
 * Rendered as JSON for the Scan page; it is logged once by FaceIdService, so it is not reported again.
 */
class FaceIdException extends RuntimeException
{
    /** Codes the person fixes by taking another picture. */
    private const RETAKE = [
        'face_not_detected' => 'No face found. Face the camera in good light and try again.',
        'multiple_faces' => 'More than one face is in the picture. Make sure only you are in view.',
        'face_too_small' => 'Your face is too small in the picture. Move closer to the camera.',
        'image_blurry' => 'The picture is blurry. Hold still and try again.',
        'poor_lighting' => 'The lighting is too dark or too bright. Find even light on your face.',
        'image_too_large' => 'The picture is too large. Try again.',
        'invalid_image' => 'The picture could not be read. Try again.',
    ];

    private const PERSON = [
        'person_not_found' => 'Your face is not registered yet. Register it first.',
        'already_registered' => 'Your face is already registered.',
        'duplicate_face' => 'This face is already registered to another account. Contact the CPSU ONE administrators.',
        'consent_required' => 'Your consent is needed before your face can be registered.',
        'invalid_person_id' => 'Your employee ID cannot be used for face registration. Contact the CPSU ONE administrators.',
    ];

    /** Configuration problems: the person cannot fix them. */
    private const CONFIG = ['not_configured', 'unauthorized', 'forbidden_scope', 'system_pending', 'system_suspended'];

    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 0,
        public readonly ?string $requestId = null,
    ) {
        parent::__construct($message);
    }

    public static function notConfigured(): self
    {
        return new self('not_configured', 'Set FACEID_API_KEY in .env — get it from the FaceID dashboard → API Keys.');
    }

    public function isRetake(): bool
    {
        return isset(self::RETAKE[$this->errorCode]);
    }

    public function userMessage(): string
    {
        return self::RETAKE[$this->errorCode]
            ?? self::PERSON[$this->errorCode]
            ?? match (true) {
                in_array($this->errorCode, self::CONFIG, true) => 'Face recognition is not available right now. Contact the CPSU ONE administrators.',
                in_array($this->errorCode, ['rate_limit_exceeded', 'quota_exceeded'], true) => 'Face recognition is busy. Wait a minute and try again.',
                default => 'The face recognition service did not answer. Try again.',
            };
    }

    public function render(): JsonResponse
    {
        $status = match (true) {
            $this->isRetake(), isset(self::PERSON[$this->errorCode]) => 422,
            in_array($this->errorCode, self::CONFIG, true) => 503,
            in_array($this->errorCode, ['rate_limit_exceeded', 'quota_exceeded'], true) => 429,
            default => 502,
        };

        return response()->json([
            'message' => $this->userMessage(),
            'code' => $this->errorCode,
            'retake' => $this->isRetake(),
            'request_id' => $this->requestId,
        ], $status);
    }

    /** Already logged by FaceIdService (with the request id); nothing more to report. */
    public function report(): void {}
}
