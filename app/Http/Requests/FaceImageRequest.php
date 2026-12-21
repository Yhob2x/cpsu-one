<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** One camera frame for a FaceID quality check or verification (the page downscales to about 960 px). */
class FaceImageRequest extends FormRequest
{
    /** FaceID limits: JPEG, PNG or WebP, at most 2 MB. */
    public const IMAGE = ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'];

    public const POSES = ['front', 'left', 'right', 'up', 'down'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'image' => self::IMAGE,
            'pose' => ['nullable', Rule::in(self::POSES)],
        ];
    }
}
