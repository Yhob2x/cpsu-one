<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SystemRequest;
use App\Models\SystemCategory;
use App\Models\UniversitySystem;
use App\Models\User;
use App\Support\Audit;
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
            'system' => [...$system->toArray(), 'category' => $system->category?->name],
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
