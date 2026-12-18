<?php

namespace App\Console\Commands;

use App\Integrations\Hris\HrisClient;
use App\Integrations\Hris\HrisPhoto;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Updates existing accounts from HRIS (POST /v1/employees/list), matched by HRIS employee id,
 * or linked once by org email when exactly one HRIS record has it.
 * Suspended in HRIS => account deactivated, so password and passkey sign-in stop too
 * (Google sign-in already asks HRIS every time). It never creates or reactivates accounts.
 */
class HrisSync extends Command
{
    protected $signature = 'hris:sync
        {--ping : Only check that HRIS is reachable (fetches no personal data)}
        {--dry-run : Show what would change without saving}';

    protected $description = 'Synchronize employee accounts from HRIS';

    public function handle(HrisClient $hris): int
    {
        try {
            if ($this->option('ping')) {
                $hris->ping();
                $this->info('HRIS is reachable.');

                return self::SUCCESS;
            }

            return $this->sync($hris);
        } catch (Throwable $e) {
            // Log the class and message only: never tokens or employee records.
            Log::warning('HRIS sync failed', ['error' => $e::class, 'message' => $e->getMessage()]);
            $this->error('HRIS is unavailable: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    private function sync(HrisClient $hris): int
    {
        $counts = ['updated' => 0, 'deactivated' => 0, 'unchanged' => 0, 'no_account' => 0, 'invalid' => 0];

        // Photos are kept only for people with an account (matched by HRIS id or email).
        $linked = array_flip(User::whereNotNull('hris_employee_id')->pluck('hris_employee_id')->map(fn ($id) => (int) $id)->all());
        $emails = array_flip(User::pluck('email')->map(fn ($e) => strtolower((string) $e))->all());

        // Fetch every page before saving anything: a failed page leaves the database untouched.
        $rows = [];
        foreach ($hris->employees() as $row) {
            $v = Validator::make(is_array($row) ? $row : [], [
                'id' => ['required', 'integer', 'min:1'],
                'fullname' => ['nullable', 'string', 'max:255'],
                'campus' => ['nullable', 'string', 'max:255'],
                'office' => ['nullable', 'string', 'max:255'],
                'account_status' => ['required', 'in:Active,Suspended'],
                'org_email' => ['nullable', 'string', 'max:255'],
            ]);
            if ($v->fails()) {
                $counts['invalid']++;

                continue;
            }
            $data = $v->validated();
            // The photo file is written now (content-addressed, so a rolled-back run leaves nothing wrong),
            // so the image data is not held in memory for every employee.
            $hasAccount = isset($linked[(int) $data['id']]) || isset($emails[strtolower(trim((string) ($data['org_email'] ?? '')))]);
            $data['photo_path'] = $hasAccount ? HrisPhoto::save((int) $data['id'], $row['image'] ?? null, ! $this->option('dry-run')) : null;
            $rows[] = $data;
        }
        unset($row);

        $replaced = [];

        // Some employees share an email; a shared email never links an account.
        $emailCounts = array_count_values(array_filter(array_map(
            fn ($r) => strtolower(trim((string) ($r['org_email'] ?? ''))), $rows)));

        DB::beginTransaction();

        try {
            foreach ($rows as $data) {
                $hrisId = (int) $data['id'];
                $email = strtolower(trim((string) ($data['org_email'] ?? '')));

                $user = User::where('hris_employee_id', $hrisId)->first();
                if (! $user && $email !== '' && $emailCounts[$email] === 1) {
                    $user = User::whereNull('hris_employee_id')->where('email', $email)->first();
                    $user?->forceFill(['hris_employee_id' => $hrisId]);
                }
                if (! $user) {
                    $counts['no_account']++;

                    continue;
                }

                if (! empty($data['fullname'])) {
                    $user->name = $data['fullname'];
                }
                $suspend = $data['account_status'] === 'Suspended' && $user->isActive();
                if ($suspend) {
                    $user->status = 'inactive';
                }

                // Display copy of what HRIS reports; nothing else in CPSU ONE depends on it.
                $profile = $user->employeeProfile;
                $profile?->fill(['campus' => $data['campus'] ?? null, 'office' => $data['office'] ?? null, 'photo_path' => $data['photo_path']]);
                if ($profile?->isDirty('photo_path')) {
                    $replaced[] = $profile->getOriginal('photo_path');
                }

                if (! $user->isDirty() && ! $profile?->isDirty()) {
                    $counts['unchanged']++;

                    continue;
                }

                $changed = array_keys(array_merge($user->getDirty(), $profile?->getDirty() ?? []));
                $this->line(($this->option('dry-run') ? 'Would update ' : 'Updated ').'HRIS #'.$hrisId.': '.implode(', ', $changed));

                $user->save();
                $profile?->save();
                Audit::log($suspend ? 'user.hris_suspended' : 'user.hris_synced', $user, array_merge($user->getChanges(), $profile?->getChanges() ?? []));
                $counts[$suspend ? 'deactivated' : 'updated']++;
            }
        } catch (Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        if ($this->option('dry-run')) {
            DB::rollBack();
        } else {
            DB::commit();
            array_map(HrisPhoto::delete(...), $replaced);
        }

        $this->table(array_keys($counts), [array_values($counts)]);

        return self::SUCCESS;
    }
}
