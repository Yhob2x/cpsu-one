<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CalendarEventRequest;
use App\Models\CalendarEvent;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Admin → Calendar: the dashboard's calendar of activities. Same permission as announcements. */
class CalendarEventController extends Controller
{
    public function index(Request $request): Response
    {
        $year = $request->integer('year') ?: now()->year;

        return Inertia::render('admin/calendar/Index', [
            'year' => $year,
            'events' => CalendarEvent::whereYear('starts_on', $year)->orderBy('starts_on')->orderBy('title')->get()
                ->map(fn (CalendarEvent $e) => $e->toCalendar()),
            'categories' => CalendarEvent::CATEGORIES,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/calendar/Form', ['categories' => CalendarEvent::CATEGORIES]);
    }

    public function store(CalendarEventRequest $request): RedirectResponse
    {
        $event = CalendarEvent::create($request->validated());

        Audit::log('calendar.created', $event, ['title' => $event->title]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Calendar entry saved.']);

        return to_route('admin.calendar.index', ['year' => $event->starts_on->year]);
    }

    public function edit(CalendarEvent $calendar): Response
    {
        return Inertia::render('admin/calendar/Form', [
            'categories' => CalendarEvent::CATEGORIES,
            'event' => $calendar->toCalendar(),
        ]);
    }

    public function update(CalendarEventRequest $request, CalendarEvent $calendar): RedirectResponse
    {
        $calendar->update($request->validated());

        Audit::log('calendar.updated', $calendar, ['title' => $calendar->title]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Calendar entry updated.']);

        return to_route('admin.calendar.index', ['year' => $calendar->starts_on->year]);
    }

    public function destroy(CalendarEvent $calendar): RedirectResponse
    {
        Audit::log('calendar.deleted', $calendar, ['title' => $calendar->title]);
        $calendar->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Calendar entry deleted.']);

        return to_route('admin.calendar.index', ['year' => $calendar->starts_on->year]);
    }
}
