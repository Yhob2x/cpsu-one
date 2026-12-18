<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CalendarEventRequest;
use App\Models\CalendarEvent;
use App\Services\CalendarExtractor;
use App\Support\Audit;
use Database\Seeders\CalendarSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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

    /**
     * Upload a printed calendar of activities (image/PDF): Claude reads its dated entries, the monthly
     * Admin Council and DTR dates are added, and anything already in the calendar (same title and start) is skipped.
     */
    public function import(Request $request, CalendarExtractor $extractor): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'],
        ]);
        $year = (int) $data['year'];

        set_time_limit(300);
        try {
            $rows = $extractor->extract($data['file'], $year);
        } catch (\Throwable $e) {
            report($e);
            Inertia::flash('toast', ['type' => 'error', 'message' => 'The calendar could not be read. Try a clearer image or the PDF.']);

            return to_route('admin.calendar.index', ['year' => $year]);
        }

        // Keep only well-formed entries of this year; the model's output is checked like any other input.
        $rows = array_values(array_filter($rows, fn (array $r) => Validator::make($r, [
            'category' => ['required', Rule::in(array_keys(CalendarEvent::CATEGORIES))],
            'title' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date_format:Y-m-d', "after_or_equal:{$year}-01-01", "before_or_equal:{$year}-12-31"],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ])->passes()));

        $holidays = array_column(array_filter($rows, fn (array $r) => in_array($r['category'], ['holiday', 'special'], true)), 'starts_on');
        foreach (CalendarSeeder::monthly($year, $holidays) as [$category, $title, $start]) {
            $rows[] = ['category' => $category, 'title' => $title, 'starts_on' => $start, 'ends_on' => null];
        }

        $added = 0;
        DB::transaction(function () use ($rows, &$added) {
            foreach ($rows as $r) {
                if (! CalendarEvent::where('title', $r['title'])->whereDate('starts_on', $r['starts_on'])->exists()) {
                    CalendarEvent::create($r);
                    $added++;
                }
            }
        });

        Audit::log('calendar.imported', null, ['year' => $year, 'added' => $added]);
        Inertia::flash('toast', ['type' => 'success', 'message' => "{$added} calendar entries imported for {$year}. Please review them."]);

        return to_route('admin.calendar.index', ['year' => $year]);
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
