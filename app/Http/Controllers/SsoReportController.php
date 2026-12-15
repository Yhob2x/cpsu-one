<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\UniversitySystem;
use App\Support\SsoProblems;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * A connected system tells CPSU ONE why it refused a one-click link. No login: systems hold no secret.
 * A report counts only if its "link" (sha256 of the cpsu_sig CPSU ONE sent) matches a launch CPSU ONE
 * recorded in the last 15 minutes for that system, once per link; anything else is dropped silently.
 */
class SsoReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate([
            'aud' => ['required', 'string', 'max:50'],
            'reason' => ['required', Rule::in(SsoProblems::reportable())],
            'link' => ['required', 'string', 'regex:/^[0-9a-f]{64}$/'],
        ]);

        $launch = ActivityLog::where('action', 'system.launched')
            ->where('properties->sig_hash', $data['link'])
            ->where('created_at', '>=', now()->subMinutes(15))
            ->first();
        $system = $launch ? UniversitySystem::find($launch->subject_id) : null;

        if ($launch && $system && strtoupper($system->code) === strtoupper($data['aud'])
            && ! ActivityLog::where('action', 'system.sign_in_failed')->where('properties->sig_hash', $data['link'])->exists()) {
            ActivityLog::create([
                'user_id' => $launch->user_id, // the employee who clicked, from CPSU ONE's own record
                'action' => 'system.sign_in_failed',
                'subject_type' => 'UniversitySystem',
                'subject_id' => $system->id,
                'properties' => ['code' => $system->code, 'reason' => $data['reason'], 'sig_hash' => $data['link'], 'reported_by' => 'system'],
                'ip_address' => $request->ip(),
            ]);
        }

        return response()->noContent(); // same answer either way: reveals nothing about links or employees
    }
}
