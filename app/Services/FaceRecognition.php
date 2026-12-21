<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Face recognition through an external API (FACE_RECOGNITION_URL / FACE_RECOGNITION_KEY).
 *
 * PLUG-IN POINT: the API is not chosen yet. When it is, change the request in identify()
 * and the four response fields it maps to; the Scan page only reads those four.
 */
class FaceRecognition
{
    public function configured(): bool
    {
        return filled(config('services.face_recognition.url'));
    }

    /**
     * Sends one photo and returns who it matches.
     *
     * @return array{matched: bool, employee_id: ?string, name: ?string, confidence: ?float}
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function identify(UploadedFile $photo): array
    {
        $key = config('services.face_recognition.key');
        $image = $photo->get();
        if ($image === false) {
            throw new \RuntimeException('The uploaded photo could not be read.');
        }

        $response = Http::acceptJson()
            ->timeout(20)
            ->when(filled($key), fn ($request) => $request->withToken($key))
            ->attach('image', $image, 'face.jpg')
            ->post(config('services.face_recognition.url'))
            ->throw();

        // Assumed response: {"matched": true, "employee_id": "EMP0463", "name": "...", "confidence": 0.97}
        return [
            'matched' => (bool) $response->json('matched', false),
            'employee_id' => $response->json('employee_id'),
            'name' => $response->json('name'),
            'confidence' => is_numeric($response->json('confidence')) ? (float) $response->json('confidence') : null,
        ];
    }
}
