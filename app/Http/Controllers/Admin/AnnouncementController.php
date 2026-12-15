<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnnouncementRequest;
use App\Models\Announcement;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/announcements/Index', [
            'announcements' => Announcement::withCount('readers')
                ->latest('id')
                ->paginate(20)
                ->through(fn (Announcement $a) => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'category' => $a->category,
                    'published_at' => $a->published_at?->toIso8601String(),
                    'expires_at' => $a->expires_at?->toIso8601String(),
                    'reads' => $a->readers_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/announcements/Form', $this->formOptions());
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $announcement = Announcement::create([...$this->attributes($request), 'created_by' => $request->user()->id]);

        Audit::log('announcement.created', $announcement, ['title' => $announcement->title]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Announcement saved.']);

        return to_route('admin.announcements.index');
    }

    public function edit(Announcement $announcement): Response
    {
        return Inertia::render('admin/announcements/Form', [
            ...$this->formOptions(),
            'announcement' => [
                ...$announcement->only(['id', 'title', 'body', 'category']),
                'published_at' => $announcement->published_at?->format('Y-m-d\TH:i'),
                'expires_at' => $announcement->expires_at?->format('Y-m-d\TH:i'),
            ],
        ]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->attributes($request));

        Audit::log('announcement.updated', $announcement, ['title' => $announcement->title]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Announcement updated.']);

        return to_route('admin.announcements.index');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Audit::log('announcement.deleted', $announcement, ['title' => $announcement->title]);
        $announcement->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Announcement deleted.']);

        return to_route('admin.announcements.index');
    }

    /** @return array<string, mixed> */
    private function attributes(AnnouncementRequest $request): array
    {
        return Arr::only($request->validated(), ['title', 'body', 'category', 'published_at', 'expires_at']);
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return ['categories' => Announcement::CATEGORIES];
    }
}
