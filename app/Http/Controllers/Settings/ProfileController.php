<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Integrations\Hris\HrisClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Read-only: shows only what HRIS holds about the employee (docs/cpsu-hris-data.md, "Employee fields"). */
class ProfileController extends Controller
{
    private const FIELDS = ['id', 'fullname', 'campus', 'office', 'account_status', 'org_email', 'gender'];

    public function edit(Request $request, HrisClient $hris): Response
    {
        $user = $request->user()->load('employeeProfile');
        $record = null;
        $source = 'unlinked';

        if ($user->hris_employee_id !== null) {
            try {
                $record = array_intersect_key($hris->employee((int) $user->hris_employee_id), array_flip(self::FIELDS));
                $source = 'live';
            } catch (Throwable $e) {
                Log::warning('HRIS profile lookup failed', ['error' => $e::class, 'message' => $e->getMessage()]);

                // Last copy the sync or sign-in saved from HRIS; status and gender are not kept locally.
                $record = [
                    'id' => $user->hris_employee_id,
                    'fullname' => $user->name,
                    'campus' => $user->employeeProfile?->campus,
                    'office' => $user->employeeProfile?->office,
                    'org_email' => $user->email,
                ];
                $source = 'saved';
            }
        }

        return Inertia::render('settings/Profile', [
            'hris' => $record === null ? null : array_merge(array_fill_keys(self::FIELDS, null), $record),
            'source' => $source,
            'status' => $request->session()->get('status'),
        ]);
    }
}
