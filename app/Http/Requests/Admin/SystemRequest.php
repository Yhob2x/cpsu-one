<?php

namespace App\Http\Requests\Admin;

use App\Models\UniversitySystem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('systems.manage');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('systems')->ignore($this->route('system'))],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:100'],
            'url' => ['required', 'url:http,https', 'max:2048'],
            'icon' => ['nullable', 'string', 'max:50'],
            'access_type' => ['required', Rule::in(array_keys(UniversitySystem::ACCESS_TYPES))],
            'status' => ['required', Rule::in(array_keys(UniversitySystem::STATUSES))],
            'integration_method' => ['required', Rule::in(array_keys(UniversitySystem::INTEGRATION_METHODS))],
            'is_visible' => ['boolean'],
        ];
    }
}
