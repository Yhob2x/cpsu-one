<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\EmployeeProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Read-only for employees: identity and assignment data is maintained by administrators / HRIS. */
class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user()->load('employeeProfile', 'roles');
        $profile = $user->employeeProfile;

        return Inertia::render('settings/Profile', [
            'employee' => [
                'name' => $user->name,
                'email' => $user->email,
                'employee_number' => $profile?->employee_number,
                'category' => $profile ? (EmployeeProfile::CATEGORIES[$profile->employee_category] ?? $profile->employee_category) : null,
                'employment_status' => $profile?->employment_status,
                'position_title' => $profile?->position_title,
                'campus' => $profile?->campus,
                'office' => $profile?->office,
                'official_phone' => $profile?->official_phone,
                'roles' => $user->roles->pluck('name'),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
            ],
            'status' => $request->session()->get('status'),
            'supportContact' => config('cpsu.support_contact'),
        ]);
    }
}
