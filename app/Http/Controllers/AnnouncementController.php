<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('announcements/Index', [
            'announcements' => Announcement::visibleTo($user)
                ->withExists(['readers as is_read' => fn ($q) => $q->whereKey($user->id)])
                ->latest('published_at')
                ->paginate(15)
                ->through(fn (Announcement $a) => self::summary($a)),
        ]);
    }

    public function show(Request $request, Announcement $announcement): Response
    {
        $user = $request->user();

        // 404, not 403: don't reveal drafts or expired announcements.
        abort_unless(Announcement::visibleTo($user)->whereKey($announcement->id)->exists(), 404);

        $announcement->readers()->syncWithoutDetaching([$user->id => ['read_at' => now()]]);

        return Inertia::render('announcements/Show', [
            'announcement' => [
                ...self::summary($announcement),
                'body' => $announcement->body,
                'author' => $announcement->author?->name,
                'expires_at' => $announcement->expires_at?->toIso8601String(),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public static function summary(Announcement $a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->title,
            'excerpt' => Str::limit($a->body, 160),
            'category' => $a->category,
            'published_at' => $a->published_at?->toIso8601String(),
            'is_read' => (bool) ($a->is_read ?? false),
        ];
    }
}
