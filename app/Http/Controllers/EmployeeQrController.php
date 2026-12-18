<?php

namespace App\Http\Controllers;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The employee's own QR code (bottom bar "QR code"). It holds only the employee ID, e.g. EMP0463,
 * which time-entry and attendance scanners read.
 */
class EmployeeQrController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user()->load('employeeProfile');

        if ($user->hris_employee_id === null) {
            return response()->json(['message' => 'Your account is not linked to an HRIS record yet, so it has no employee ID. Sign in with Google once, or contact the CPSU ONE administrators.'], 404);
        }

        $id = self::employeeId((int) $user->hris_employee_id);
        $profile = $user->employeeProfile;

        return response()->json([
            'employee_id' => $id,
            'name' => $user->name,
            // HRIS sends no position yet, so the office stands in until it does.
            'position' => $profile?->position_title ?: $profile?->office,
            'svg' => self::svg($id),
        ]);
    }

    /** HRIS employee 463 => EMP0463 (at least four digits). */
    public static function employeeId(int $hrisId): string
    {
        return 'EMP'.Str::padLeft((string) $hrisId, 4, '0');
    }

    private static function svg(string $text): string
    {
        $svg = (new Writer(new ImageRenderer(
            // Black on white with a one-module quiet zone: the card around it adds the rest.
            new RendererStyle(240, 1, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 0, 0))),
            new SvgImageBackEnd,
        )))->writeString($text);

        // Drop the XML declaration so the SVG can sit inside the page.
        return trim(substr($svg, strpos($svg, "\n") + 1));
    }
}
