<?php

namespace App\Http\Controllers;

use App\Integrations\Hris\HrisClient;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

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
            // Deferred: a slow HRIS must not hold up the page. The page polls this prop every minute.
            'hris' => Inertia::defer(fn () => self::markSeen($user, self::fromHris($user))),
        ]);
    }

    /**
     * The employee is looking at these HRIS announcements: the bell stops counting them.
     *
     * @template T of array{id: int}
     *
     * @param  list<T>  $announcements
     * @return list<T>
     */
    private static function markSeen(User $user, array $announcements): array
    {
        $newest = max([0, ...array_column($announcements, 'id')]);
        if ($newest > $user->hris_seen_announcement_id) {
            // Direct update: only ever moves forward, and touches no other column (or updated_at).
            User::whereKey($user->id)->where('hris_seen_announcement_id', '<', $newest)
                ->toBase()->update(['hris_seen_announcement_id' => $newest]);
        }

        return $announcements;
    }

    /**
     * Active HRIS announcements for all campuses plus the employee's own campus; [] when HRIS cannot be reached.
     *
     * @return list<array{id: int, title: string, details: ?string, campus: ?string, start: ?string, end: ?string, when: string}>
     */
    public static function fromHris(User $user): array
    {
        try {
            $all = app(HrisClient::class)->announcements();
        } catch (Throwable $e) {
            Log::warning('HRIS announcements failed', ['error' => $e::class, 'message' => $e->getMessage()]);

            return [];
        }

        $campus = mb_strtolower(trim((string) $user->employeeProfile?->campus));
        $text = fn (mixed $v) => is_scalar($v) && trim((string) $v) !== '' ? (string) $v : null;

        return array_values(array_map(fn (array $a) => [
            'id' => (int) ($a['id'] ?? 0),
            'title' => (string) ($a['title'] ?? ''),
            'details' => $text($a['details'] ?? null),
            'campus' => $text($a['campus'] ?? null),
            'start' => $text($a['start'] ?? null),
            'end' => $text($a['end'] ?? null),
            'when' => (string) ($text($a['when'] ?? null) ?? ''),
        ], array_filter($all, fn (array $a) => $text($a['campus'] ?? null) === null
            || mb_strtolower(trim((string) $a['campus'])) === $campus)));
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
