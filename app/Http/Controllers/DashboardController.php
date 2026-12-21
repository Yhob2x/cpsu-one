<?php

namespace App\Http\Controllers;

use App\Integrations\CpsuNews;
use App\Models\Announcement;
use App\Models\CalendarEvent;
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
            // Updates on the dashboard come from HRIS (deferred; the page polls it every minute).
            'hris' => Inertia::defer(fn () => AnnouncementController::fromHris($user)),
            // HRIS announcements newer than this are new to the employee (counted on the bell).
            'hrisSeen' => (int) $user->hris_seen_announcement_id,
            // Deferred: a cold cache fetches cpsu.edu.ph, which must not hold up the first paint.
            'news' => Inertia::defer(fn () => app(CpsuNews::class)->featured()),
            'newsArchive' => CpsuNews::ARCHIVE,
            // Calendar of activities (Admin → Calendar): this year and the next, so December can page into January.
            'calendar' => CalendarEvent::whereBetween('starts_on', [now()->startOfYear(), now()->addYear()->endOfYear()])
                ->orderBy('starts_on')->orderBy('title')->get()->map(fn (CalendarEvent $e) => $e->toCalendar()),
            // Same verse for everyone today, from the local BSB (cached); null until cpsu:bible-import has run.
            'verse' => app(DailyVerse::class)->today(),
            'stats' => [
                'systems' => UniversitySystem::accessibleBy($user)->count(),
                'unread' => Announcement::visibleTo($user)
                    ->whereDoesntHave('readers', fn ($q) => $q->whereKey($user->id))->count(),
            ],
        ]);
    }
}
