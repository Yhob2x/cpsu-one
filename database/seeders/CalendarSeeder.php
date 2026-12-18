<?php

namespace Database\Seeders;

use App\Models\CalendarEvent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * FY 2026 CPSU Calendar ("Important Dates to Remember"), as printed. Real data, so it runs in every environment.
 * Runs once per year: when that year already has entries it does nothing, so edits made under Admin → Calendar stay.
 */
class CalendarSeeder extends Seeder
{
    private const YEAR = 2026;

    public function run(): void
    {
        if (CalendarEvent::whereYear('starts_on', self::YEAR)->exists()) {
            return;
        }

        $off = array_map(fn (array $e) => $e[2], array_filter(self::printed(), fn (array $e) => in_array($e[0], ['holiday', 'special'], true)));

        foreach ([...self::printed(), ...self::monthly(self::YEAR, $off)] as [$category, $title, $start, $end]) {
            CalendarEvent::create(['category' => $category, 'title' => $title, 'starts_on' => $start, 'ends_on' => $end]);
        }
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: ?string}> [category, title, start, end] in Y-m-d */
    private static function printed(): array
    {
        $d = fn (string $md) => self::YEAR.'-'.$md;
        $rows = [
            // Regular holidays
            ['holiday', "New Year's Day", '01-01'], ['holiday', 'Maundy Thursday', '04-09'], ['holiday', 'Araw ng Kagitingan', '04-09'],
            ['holiday', 'Good Friday', '04-10'], ['holiday', 'Labor Day', '05-01'], ['holiday', 'Independence Day', '06-12'],
            ['holiday', 'National Heroes Day', '08-31'], ['holiday', 'Bonifacio Day', '11-30'], ['holiday', 'Christmas Day', '12-25'],
            ['holiday', 'Rizal Day', '12-30'],
            // Special non-working days
            ['special', 'Chinese New Year', '02-10'], ['special', 'EDSA People Power Revolution Anniversary', '02-25'],
            ['special', 'Black Saturday', '04-11'], ['special', 'Ninoy Aquino Day', '08-21'], ['special', "All Saints' Day", '11-01'],
            ['special', "All Souls' Day", '11-02'], ['special', 'Christmas Eve', '12-24'], ['special', "New Year's Eve", '12-31'],
            // Entrance exam (Main Campus: MWF, January to March, not listed day by day)
            ['academic', 'Entrance Exam – Hinoba-an', '01-08', '01-09'], ['academic', 'Entrance Exam – Hinigaran', '01-14', '01-16'],
            ['academic', 'Entrance Exam – San Carlos', '01-27', '01-30'], ['academic', 'Entrance Exam – Victorias', '02-04', '02-06'],
            ['academic', 'Entrance Exam – Ilog', '02-09'], ['academic', 'Entrance Exam – Cauayan', '02-11', '02-12'],
            ['academic', 'Entrance Exam – Moises Padilla', '02-16', '02-18'], ['academic', 'Entrance Exam – Candoni', '02-24'],
            ['academic', 'Entrance Exam – Sipalay', '02-27'],
            // Enrollment
            ['academic', 'Enrollment – Mid-Year SY 25-26', '05-11', '05-15'], ['academic', 'Enrollment – 1st Sem SY 26-27', '06-01', '06-26'],
            ['academic', 'Enrollment – 2nd Sem SY 26-27', '11-16', '11-20'],
            // Start of classes
            ['academic', 'Start of Classes – 2nd Sem SY 25-26 (continuation)', '01-05'], ['academic', 'Start of Classes – Mid-Year SY 25-26', '05-18'],
            ['academic', 'Start of Classes – 1st Sem SY 26-27', '06-29'], ['academic', 'Start of Classes – 2nd Sem SY 26-27', '11-23'],
            // Exams
            ['academic', 'Midterm Exam – 2nd Sem SY 25-26', '02-19', '02-24'], ['academic', 'Final Exam (Grad) – 2nd Sem SY 25-26', '04-22', '04-24'],
            ['academic', 'Final Exam (Non-Grad) – 2nd Sem SY 25-26', '05-04', '05-08'], ['academic', 'Exam – Midyear SY 25-26', '06-23'],
            ['academic', 'Midterm Exam – 1st Sem SY 26-27', '08-26', '09-02'], ['academic', 'Final Exam – 1st Sem SY 26-27', '10-30', '11-06'],
            // Commencement
            ['academic', 'Commencement Exercises – All Campuses', '05-11', '05-26'],
            // PR system deadlines
            ['deadline', 'PR for Common Supplies (Income) Q1, Q2', '02-02', '02-13'], ['deadline', 'PR for Graduation, Recognition, Retreats', '03-02', '03-13'],
            ['deadline', 'PR for Common Supplies (GAA) Q3, Q4', '05-04', '05-08'], ['deadline', 'PR for 2026 U-Week, Charter Day', '06-01', '06-15'],
            ['deadline', 'PR for Early Procurement 2027', '09-21'], ['deadline', 'PR for 2026 Year-end Activities', '11-03'],
            // Syllabus / exam / TOS / grades
            ['deadline', 'TOS, Midterm Exam (Non-Grad) – 2nd Sem SY 25-26', '02-12'], ['deadline', 'TOS, Final Exam (Non-Grad) – 2nd Sem SY 25-26', '04-15'],
            ['deadline', 'Grades (Grad) – 2nd Sem SY 25-26', '05-01'], ['deadline', 'Grades (Non-Grad) – 2nd Sem SY 25-26', '05-22'],
            ['deadline', 'Syllabi – 1st Sem SY 26-27', '07-06'], ['deadline', 'TOS, Midterm Exam – 1st Sem SY 26-27', '08-19'],
            ['deadline', 'TOS, Final Exam – 1st Sem SY 26-27', '10-23'], ['deadline', 'Deadline of Grades – 1st Sem SY 26-27', '11-20'],
            ['deadline', 'Faculty Loading – 2nd Sem SY 26-27', '10-26'], ['deadline', 'Syllabi – 2nd Sem SY 26-27', '12-01'],
            // D/IPC and D/IPCR (IPC/Rs to HRMO, DPC/Rs to PDO)
            ['deadline', 'IPCR H2 2025 (to HRMO)', '01-30'], ['deadline', 'DPCR H2 2025 (to PDO)', '02-06'], ['deadline', 'DPC H2 2026 (to PDO)', '04-30'],
            ['deadline', 'IPC H2 2026 (to HRMO)', '06-15'], ['deadline', 'IPCR H1 2026 (to HRMO)', '07-15'], ['deadline', 'DPCR H1 2026 (to PDO)', '08-07'],
            ['deadline', 'IPC H1 2027, Faculty (to HRMO)', '11-20'], ['deadline', 'DPC H1 2027 (to PDO)', '11-20'], ['deadline', 'IPC H1 2027, NTP (to HRMO)', '12-11'],
            // Other important dates
            ['event', 'U-Week Planning', '01-26'], ['event', 'U-Week Planning', '06-09'],
            ['event', 'Recertification Audit', '02-04', '02-06'], ['event', 'Research Conference', '02-19', '02-20'],
            ['event', 'Midyear Convention (NTP)', '05-14', '05-16'], ['event', '80th Recognition Day', '05-18'],
            ['event', 'Midyear Convention (Faculty)', '06-01', '06-05'], ['event', 'ISO Internal Quality Audit', '07-28', '07-30'],
            ['event', 'MR of ISO Audit Findings', '08-10'], ['event', 'Research Conference', '09-24', '09-25'],
            ['event', 'University Week, Foundation Day', '09-28', '10-02'], ['event', 'Charter Celebration', '10-19'],
            ['event', 'ISO Internal Quality Audit', '12-15', '12-18'], ['event', 'MR of ISO Audit Findings', '12-23'],
        ];

        return array_map(fn (array $r) => [$r[0], $r[1], $d($r[2]), isset($r[3]) ? $d($r[3]) : null], $rows);
    }

    /**
     * Admin Council (1st Wednesday) and DTR submission (5th working day: weekdays that are not holidays).
     * Acad Council ("2nd Wed every other month") is left out: the printed calendar does not say which months.
     * Also used by Admin → Calendar → Import for other years.
     *
     * @param  array<string>  $holidays  Y-m-d dates that are not working days
     * @return list<array{0: string, 1: string, 2: string, 3: null}>
     */
    public static function monthly(int $year, array $holidays): array
    {
        $off = array_flip($holidays);
        $rows = [];

        foreach (range(1, 12) as $month) {
            $first = Carbon::create($year, $month, 1);
            $rows[] = ['event', 'Admin Council', $first->copy()->nthOfMonth(1, Carbon::WEDNESDAY)->toDateString(), null];

            $day = $first->copy();
            for ($worked = 0; ; $day->addDay()) {
                if ($day->isWeekday() && ! isset($off[$day->toDateString()]) && ++$worked === 5) {
                    break;
                }
            }
            $rows[] = ['deadline', 'DTR Submission', $day->toDateString(), null];
        }

        return $rows;
    }
}
