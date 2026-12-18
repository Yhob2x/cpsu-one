<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One entry of the CPSU calendar of activities (dashboard), edited under Admin → Calendar.
 *
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on null = a one-day event
 */
#[Fillable(['title', 'category', 'starts_on', 'ends_on'])]
class CalendarEvent extends Model
{
    public const CATEGORIES = [
        'holiday' => 'Regular holiday',
        'special' => 'Special non-working day',
        'academic' => 'Academic',
        'deadline' => 'Deadline',
        'event' => 'Event',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /** @return array{id: int, title: string, category: string, start: string, end: ?string} */
    public function toCalendar(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category,
            'start' => $this->starts_on->toDateString(),
            'end' => $this->ends_on?->toDateString(),
        ];
    }
}
