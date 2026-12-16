<?php

namespace App\Http\Controllers;

use App\Integrations\CpsuNews;
use App\Models\Announcement;
use App\Models\UniversitySystem;
use App\Services\DailyVerse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user()->load('employeeProfile');
        $favoriteIds = $user->favoriteSystems()->pluck('systems.id')->all();
        $profile = $user->employeeProfile;

        return Inertia::render('Dashboard', [
            'profile' => [
                'name' => $user->name,
                'employee_number' => $profile?->employee_number,
                'position_title' => $profile?->position_title,
                'campus' => $profile?->campus,
                'office' => $profile?->office,
                // Stored copies of HRIS fields (sign-in and hourly sync); no live HRIS call on the dashboard.
                'hris_id' => $user->hris_employee_id,
                'email' => $user->email,
            ],
            // Every system the employee may open, favorites first. The page uses the first five as
            // shortcuts and all of them as featured cards, so both follow the admin directory.
            'systems' => UniversitySystem::accessibleBy($user)->with('category')->orderBy('name')->get()
                ->map(fn (UniversitySystem $s) => $s->toCard($favoriteIds))
                ->sortByDesc('is_favorite')->values(),
            'recent' => $user->recentSystems()->accessibleBy($user)->with('category')->limit(6)->get()
                ->map(fn (UniversitySystem $s) => $s->toCard($favoriteIds)),
            'announcements' => Announcement::visibleTo($user)
                ->withExists(['readers as is_read' => fn ($q) => $q->whereKey($user->id)])
                ->latest('published_at')->limit(5)->get()
                ->map(fn (Announcement $a) => AnnouncementController::summary($a)),
            // Deferred: a cold cache fetches cpsu.edu.ph, which must not hold up the first paint.
            'news' => Inertia::defer(fn () => app(CpsuNews::class)->featured()),
            'newsArchive' => CpsuNews::ARCHIVE,
            // Same verse for everyone today, from the local KJV (cached); null until cpsu:bible-import has run.
            'verse' => app(DailyVerse::class)->today(),
            'stats' => [
                'systems' => UniversitySystem::accessibleBy($user)->count(),
                'unread' => Announcement::visibleTo($user)
                    ->whereDoesntHave('readers', fn ($q) => $q->whereKey($user->id))->count(),
            ],
        ]);
    }
}
