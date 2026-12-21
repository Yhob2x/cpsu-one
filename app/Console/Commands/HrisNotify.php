<?php

namespace App\Console\Commands;

use App\Integrations\Hris\HrisClient;
use App\Models\PushSubscription;
use App\Services\PushNotifier;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pushes a notification for each new HRIS announcement to the employees who turned notifications on
 * (all campuses, or only the announcement's campus). Scheduled every five minutes in routes/console.php.
 */
class HrisNotify extends Command
{
    protected $signature = 'hris:notify';

    protected $description = 'Send push notifications for new HRIS announcements';

    private const TABLE = 'hris_announcement_pushes';

    public function handle(HrisClient $hris, PushNotifier $push): int
    {
        if (! PushNotifier::enabled()) {
            $this->warn('Push notifications are off: this server could not create its keys (see storage/logs).');

            return self::SUCCESS;
        }

        try {
            $announcements = $hris->announcements();
        } catch (Throwable $e) {
            Log::warning('HRIS announcements failed', ['error' => $e::class, 'message' => $e->getMessage()]);
            $this->error('HRIS is unavailable: '.$e->getMessage());

            return self::FAILURE;
        }

        $sent = DB::table(self::TABLE)->pluck('announcement_id')->map(fn ($id) => (int) $id)->flip();
        // First run: what HRIS shows now is old news, so mark it sent instead of notifying everyone at once.
        $baseline = $sent->isEmpty();

        foreach ($announcements as $a) {
            $id = (int) ($a['id'] ?? 0);
            if ($id <= 0 || $sent->has($id)) {
                continue;
            }

            if (! $baseline) {
                $details = trim(strip_tags((string) ($a['details'] ?? '')));
                $count = $push->send($this->recipients($a['campus'] ?? null), [
                    'title' => Str::limit(trim((string) ($a['title'] ?? '')) ?: 'HRIS announcement', 80),
                    'body' => Str::limit($details !== '' ? $details : 'New announcement from HRIS', 140),
                    'url' => url('/announcements'),
                    'tag' => 'hris-'.$id,
                ]);
                $this->line("HRIS announcement #{$id}: sent to {$count} device(s).");
            }

            // Recorded after sending, so an announcement interrupted by an error is tried again next run.
            DB::table(self::TABLE)->insertOrIgnore(['announcement_id' => $id, 'created_at' => now()]);
        }

        if ($baseline) {
            DB::table(self::TABLE)->insertOrIgnore(['announcement_id' => 0, 'created_at' => now()]);
            $this->info('First run: current HRIS announcements marked as sent; new ones will be pushed.');
        }

        return self::SUCCESS;
    }

    /** @return Collection<int, PushSubscription> */
    private function recipients(mixed $campus): Collection
    {
        $campus = is_scalar($campus) ? mb_strtolower(trim((string) $campus)) : '';

        return PushSubscription::query()
            ->whereHas('user', function (Builder $user) use ($campus) {
                $user->where('status', 'active');
                // Same rule as the Updates page: a campus announcement goes only to that campus.
                if ($campus !== '') {
                    $user->whereHas('employeeProfile', fn (Builder $p) => $p->whereRaw('LOWER(TRIM(campus)) = ?', [$campus]));
                }
            })
            ->get();
    }
}
