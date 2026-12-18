<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Roles only. Employee information lives in HRIS; CPSU ONE keeps no employee module.
 * Accounts are created at first Google sign-in, and here an admin changes an account's roles and status.
 */
class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/users/Index', [
            // People holding a role that grants something (baseline roles like Employee grant nothing).
            'accounts' => User::with('roles:id,name')
                ->whereHas('roles', fn (Builder $q) => $q->where('slug', Role::SUPER_ADMIN)->orHas('permissions'))
                ->orderBy('name')
                ->get()
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'status' => $u->status,
                    'roles' => $u->roles->pluck('name'),
                ]),
        ]);
    }

    /** Opens the role editor for the account with this email. */
    public function find(Request $request): RedirectResponse
    {
        $email = Str::lower(trim((string) $request->validate(['email' => ['required', 'email', 'max:255']])['email']));
        $user = User::where('email', $email)->first();

        return $user
            ? to_route('admin.users.edit', $user)
            : back()->withErrors(['email' => 'No CPSU ONE account uses this email yet. The person must sign in with their CPSU Google account once.']);
    }

    public function edit(User $user): Response
    {
        $user->load('roles:id', 'employeeProfile');

        return Inertia::render('admin/users/Form', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'hris_employee_id' => $user->hris_employee_id,
                'campus' => $user->employeeProfile?->campus,
                'office' => $user->employeeProfile?->office,
                'status' => $user->status,
                'role_ids' => $user->roles->pluck('id'),
                'microsoft_email' => $user->microsoft_email,
                'teams_connected' => $user->microsoft_token !== null,
            ],
            'roles' => Role::orderBy('id')->get(['id', 'name', 'description']),
            'statuses' => User::STATUSES,
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $oldRoles = $user->roles()->pluck('slug')->sort()->values()->all();
        $oldStatus = $user->status;

        $user->update(['status' => $data['status']]);
        $user->roles()->sync($data['role_ids'] ?? []);

        $newRoles = $user->roles()->pluck('slug')->sort()->values()->all();
        if ($oldRoles !== $newRoles) {
            Audit::log('user.roles_changed', $user, ['from' => $oldRoles, 'to' => $newRoles]);
        }
        if ($oldStatus !== $user->status) {
            Audit::log($user->isActive() ? 'user.activated' : 'user.deactivated', $user);
        }

        if (array_key_exists('microsoft_email', $data)) {
            $new = filled($data['microsoft_email']) ? Str::lower($data['microsoft_email']) : null;
            if ($new !== $user->microsoft_email) {
                // A connected Teams sign-in belongs to the old account: drop it so the new one must connect.
                Audit::log('user.microsoft_account_changed', $user, ['from' => $user->microsoft_email, 'to' => $new]);
                $user->forceFill(['microsoft_email' => $new, 'microsoft_token' => null])->save();
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Account updated.']);

        return to_route('admin.users.index');
    }
}
