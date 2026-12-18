<?php

namespace App\Integrations\Hris;

use Illuminate\Support\Facades\Storage;

/**
 * Employee photos from HRIS (the `image` data URI), kept as private files on the local disk
 * and served to the employee by ProfileController::photo.
 */
class HrisPhoto
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private const MAX_BYTES = 5 * 1024 * 1024;

    /**
     * The stored path for this photo, or null when HRIS has none (or it is not a real JPEG/PNG/WebP).
     * The name holds a hash of the bytes, so an unchanged photo keeps its path and is not written again.
     */
    public static function save(int $hrisId, mixed $dataUri, bool $write = true): ?string
    {
        if (! is_string($dataUri) || ! preg_match('#^data:image/[a-z+.-]+;base64,#i', $dataUri, $m)) {
            return null;
        }
        $bytes = base64_decode(substr($dataUri, strlen($m[0])), true);
        // The type comes from the bytes, not from the data URI's label.
        $info = is_string($bytes) && strlen($bytes) <= self::MAX_BYTES ? @getimagesizefromstring($bytes) : false;
        $ext = $info ? (self::TYPES[$info['mime']] ?? null) : null;
        if ($ext === null) {
            return null;
        }

        $path = 'hris-photos/'.$hrisId.'-'.substr(sha1($bytes), 0, 16).'.'.$ext;
        if ($write && ! Storage::disk('local')->exists($path)) {
            Storage::disk('local')->put($path, $bytes);
        }

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'hris-photos/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
