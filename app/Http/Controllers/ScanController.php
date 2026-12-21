<?php

namespace App\Http\Controllers;

use App\Services\FaceRecognition;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The Scan page (bottom bar center button): the employee's QR and the face check. */
class ScanController extends Controller
{
    public function index(FaceRecognition $face): Response
    {
        return Inertia::render('scan/Index', ['faceEnabled' => $face->configured()]);
    }

    public function face(Request $request, FaceRecognition $face): JsonResponse
    {
        $request->validate(['photo' => ['required', 'image', 'max:5120']]);

        if (! $face->configured()) {
            return response()->json(['message' => 'Face recognition is not connected yet. Ask the CPSU ONE administrators.'], 503);
        }

        try {
            return response()->json($face->identify($request->file('photo')));
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return response()->json(['message' => 'The face recognition service did not answer. Try again.'], 502);
        }
    }
}
