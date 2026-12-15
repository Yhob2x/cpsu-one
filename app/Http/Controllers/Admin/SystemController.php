<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SystemRequest;
use App\Models\ActivityLog;
use App\Models\SystemCategory;
use App\Models\UniversitySystem;
use App\Models\User;
use App\Support\Audit;
use App\Support\SsoProblems;
use App\Support\SsoSigner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class SystemController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/systems/Index', [
            'systems' => UniversitySystem::with('category:id,name')
                ->withCount('authorizedUsers')
                ->orderBy('name')
                ->get()
                ->map(fn (UniversitySystem $s) => [
                    'id' => $s->id,
                    'code' => $s->code,
                    'name' => $s->name,
                    'category' => $s->category?->name,
                    'access_type' => $s->access_type,
                    'status' => $s->status,
                    'integration_method' => $s->integration_method,
                    'is_visible' => $s->is_visible,
                    'authorized_users_count' => $s->authorized_users_count,
                ]),
            'integrationMethods' => UniversitySystem::INTEGRATION_METHODS,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/systems/Form', $this->formOptions());
    }

    public function store(SystemRequest $request): RedirectResponse
    {
        $system = UniversitySystem::create($this->attributes($request));
        Audit::log('system.created', $system, ['code' => $system->code]);

        return to_route('admin.systems.edit', $system);
    }

    public function edit(UniversitySystem $system): Response
    {
        return Inertia::render('admin/systems/Form', [
            ...$this->formOptions(),
            'system' => [...$system->toArray(), 'category' => $system->category?->name, 'has_sso_secret' => $system->ssoSecret() !== null],
            // Public, safe to show: systems verify one-click links with it.
            'ssoPublicKey' => SsoSigner::publicKey(),
            // Failed one-click sign-ins, reported by the system (kit) or recorded by CPSU ONE, with the reason explained.
            'signInProblems' => ActivityLog::with('user:id,name,email')
                ->where('action', 'system.sign_in_failed')
                ->where('subject_type', 'UniversitySystem')
                ->where('subject_id', $system->id)
                ->latest('id')->limit(20)->get()
                ->map(function (ActivityLog $log) {
                    /** @var array<string, string> $props */
                    $props = is_array($log->properties) ? $log->properties : [];

                    return [
                        'id' => $log->id,
                        'at' => $log->created_at->toIso8601String(),
                        'employee' => $log->user ? "{$log->user->name} ({$log->user->email})" : null,
                        'reported_by' => $props['reported_by'] ?? null,
                        ...(SsoProblems::REASONS[$props['reason'] ?? ''] ?? ['title' => 'Unknown reason', 'explanation' => '']),
                    ];
                }),
            'authorizedUsers' => $system->authorizedUsers()->orderBy('name')->get(['users.id', 'users.name', 'users.email'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'granted_at' => $u->pivot->getAttribute('created_at')?->toIso8601String()]),
        ]);
    }

    public function update(SystemRequest $request, UniversitySystem $system): RedirectResponse
    {
        $system->update($this->attributes($request));
        Audit::log('system.updated', $system, ['changed' => array_keys(Arr::except($system->getChanges(), ['updated_at']))]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'System updated.']);

        return back();
    }

    /**
     * New CPSU ONE sign-in secret for this system, replacing any earlier one (the old one stops working at once).
     * Shown to the admin once, to copy into the system's CPSU_ONE_SSO_SECRET; only the encrypted value is kept.
     */
    public function generateSsoSecret(UniversitySystem $system): RedirectResponse
    {
        $secret = bin2hex(random_bytes(32));
        $system->forceFill(['sso_secret' => $secret])->save(); // replaces any earlier secret: only the newest works
        Audit::log('system.sso_secret_generated', $system, ['code' => $system->code]); // never the secret

        Inertia::flash('ssoSecret', $secret);

        return back();
    }

    /** Back to the public-key method: CPSU ONE then sends this system aud + cpsu_sig links instead of sso_token. */
    public function removeSsoSecret(UniversitySystem $system): RedirectResponse
    {
        $system->forceFill(['sso_secret' => null])->save();
        Audit::log('system.sso_secret_removed', $system, ['code' => $system->code]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shared secret removed.']);

        return back();
    }

    public function grantAccess(Request $request, UniversitySystem $system): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'exists:users,email']]);
        $user = User::where('email', strtolower($data['email']))->firstOrFail();

        $system->authorizedUsers()->syncWithoutDetaching([$user->id => ['granted_by' => $request->user()->id]]);
        Audit::log('system.access_granted', $system, ['user_id' => $user->id]);

        return back();
    }

    public function revokeAccess(UniversitySystem $system, User $user): RedirectResponse
    {
        $system->authorizedUsers()->detach($user->id);
        Audit::log('system.access_revoked', $system, ['user_id' => $user->id]);

        return back();
    }

    /** @return array<string, mixed> */
    private function attributes(SystemRequest $request): array
    {
        $data = $request->validated();
        $category = filled($data['category'] ?? null) ? SystemCategory::firstOrCreate(['name' => trim($data['category'])]) : null;

        return [...Arr::except($data, 'category'), 'system_category_id' => $category?->id];
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'categories' => SystemCategory::orderBy('name')->pluck('name'),
            'accessTypes' => UniversitySystem::ACCESS_TYPES,
            'statuses' => UniversitySystem::STATUSES,
            'integrationMethods' => UniversitySystem::INTEGRATION_METHODS,
        ];
    }
}
