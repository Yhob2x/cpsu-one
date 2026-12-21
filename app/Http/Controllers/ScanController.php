<?php

namespace App\Http\Controllers;

use App\Integrations\FaceId\FaceIdService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The Scan page (bottom bar center button): the employee's QR and their face (FaceIdController). */
class ScanController extends Controller
{
    public function __invoke(Request $request, FaceIdService $faceId): Response
    {
        $user = $request->user();

        return Inertia::render('scan/Index', [
            'face' => [
                'enabled' => $faceId->configured(),
                'hasEmployeeId' => $user->hris_employee_id !== null,
                // Local record; GET /face/status asks FaceID itself.
                'registered' => $user->faceEnrollment?->registered_at !== null,
                // Local testing on a computer without a camera: pick photos instead. Never in production.
                'photoFallback' => app()->environment('local'),
            ],
        ]);
    }
}
