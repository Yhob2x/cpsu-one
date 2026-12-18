<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('users.manage');
    }

    /** @return array<string, mixed> Only CPSU ONE access is editable; who the person is comes from HRIS. */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_keys(User::STATUSES))],
            'role_ids' => ['array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            // The only Microsoft 365 account this person may connect to Messages (Teams).
            'microsoft_email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'microsoft_email')->ignore($this->route('user'))],
        ];
    }

    /**
     * Blocks privilege escalation: admins can only hand out permissions they hold themselves.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $actor = $this->user();
            /** @var User|null $target */
            $target = $this->route('user');

            if ($target?->is($actor) && $this->input('status') !== 'active') {
                $validator->errors()->add('status', 'You cannot deactivate your own account.');
            }

            if ($actor->isSuperAdmin()) {
                return;
            }

            if ($target?->isSuperAdmin()) {
                $validator->errors()->add('role_ids', 'Only a Super Administrator can change a Super Administrator account.');

                return;
            }

            $own = $actor->permissionSlugs();
            $roles = Role::with('permissions')->whereIn('id', (array) $this->input('role_ids', []))->get();

            foreach ($roles as $role) {
                if ($role->slug === Role::SUPER_ADMIN || array_diff($role->permissions->pluck('slug')->all(), $own)) {
                    $validator->errors()->add('role_ids', "You cannot assign the {$role->name} role because it grants permissions you do not have.");
                }
            }
        }];
    }
}
