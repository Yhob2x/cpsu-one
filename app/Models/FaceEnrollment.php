<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One account's FaceID consent and registration state (the face template itself lives in FaceID).
 *
 * @property string $person_id
 * @property Carbon|null $consented_at
 * @property string|null $consent_method
 * @property Carbon|null $registered_at null = not registered (never, or withdrawn)
 * @property int|null $samples
 * @property Carbon|null $withdrawn_at
 */
#[Fillable(['person_id', 'consented_at', 'consent_method', 'registered_at', 'samples', 'withdrawn_at'])]
class FaceEnrollment extends Model
{
    /** How consent is recorded: the checkbox on the Scan page, notice version 1. */
    public const CONSENT_METHOD = 'scan_page_checkbox_v1';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['consented_at' => 'datetime', 'registered_at' => 'datetime', 'withdrawn_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
