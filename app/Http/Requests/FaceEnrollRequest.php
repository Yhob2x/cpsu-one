<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Face registration: the consent checkbox plus 3-5 pictures (front, slight left, slight right...). */
class FaceEnrollRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'consent' => ['accepted'],
            'images' => ['required', 'array', 'min:3', 'max:5'],
            'images.*' => FaceImageRequest::IMAGE,
            'poses' => ['nullable', 'array', 'size:'.count((array) $this->file('images', []))],
            'poses.*' => [Rule::in(FaceImageRequest::POSES)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['consent.accepted' => 'Agree to the face registration notice first.'];
    }
}
