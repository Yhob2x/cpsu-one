<?php

namespace App\Models;

use App\Support\SsoSigner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A system registered in CPSU ONE. Registration (this row) is separate from
 * authorization (access_type / system_access) and from the target system's own login.
 */
class UniversitySystem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'system_category_id', 'code', 'name', 'description',
        'url', 'icon', 'access_type', 'status', 'integration_method', 'is_visible',
    ];

    public const ACCESS_TYPES = ['all_employees' => 'All employees', 'assigned' => 'Assigned employees only'];

    public const STATUSES = ['active' => 'Active', 'maintenance' => 'Under maintenance', 'retired' => 'Retired'];

    // Only methods CPSU ONE actually implements; OIDC, SAML and REST API were placeholders that behaved like 'link'.
    public const INTEGRATION_METHODS = ['link' => 'Secure link', 'cpsu_one' => 'CPSU ONE sign-in'];

    protected $table = 'systems';

    /** The sign-in secret never leaves the server in page props or JSON. */
    protected $hidden = ['sso_secret'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'sso_secret' => 'encrypted'];
    }

    /**
     * The system's shared secret (older sso_token method), only from the database: one place, so the last
     * one generated is always the one used and "Remove" leaves nothing behind. No secret: public-key links.
     */
    public function ssoSecret(): ?string
    {
        return filled($this->sso_secret) ? $this->sso_secret : null;
    }

    /** @return BelongsTo<SystemCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(SystemCategory::class, 'system_category_id');
    }

    /** @return BelongsToMany<User, $this, Pivot, 'pivot'> */
    public function authorizedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'system_access', 'system_id')
            ->withPivot('granted_by')
            ->withTimestamps();
    }

    /**
     * Systems the user may see in their directory (super admins see every visible system).
     *
     * @param  Builder<self>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        $query->where('is_visible', true)
            ->where('status', '!=', 'retired')
            ->when(! $user->isSuperAdmin(), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('access_type', 'all_employees')
                ->orWhereHas('authorizedUsers', fn (Builder $q) => $q->whereKey($user->id))));
    }

    public function isAccessibleBy(User $user): bool
    {
        return static::query()->whereKey($this->id)->accessibleBy($user)->exists();
    }

    /**
     * Where the launch redirect sends the user. "CPSU ONE sign-in" systems get a 60-second, one-time sign-in
     * that their cpsu-one-sso route checks (docs/integration-kit):
     * - default: cpsu_sig = RSA-SHA256("email|timestamp|CODE") with CPSU ONE's key; systems hold only the public key;
     * - older systems with a shared secret: sso_token = HMAC-SHA256("email|timestamp", that secret).
     * With neither, the plain URL is used and the system shows its own login.
     */
    public function launchUrl(User $user): string
    {
        if ($this->integration_method !== 'cpsu_one') {
            return $this->url;
        }

        $email = strtolower(trim($user->email));
        $timestamp = now()->timestamp;
        $code = strtoupper($this->code);

        if ($secret = $this->ssoSecret()) {
            $params = ['email' => $email, 'timestamp' => $timestamp, 'sso_token' => hash_hmac('sha256', "{$email}|{$timestamp}", $secret)];
        } elseif (SsoSigner::available()) {
            // The code (aud) is signed too, so a link made for one system is refused by every other.
            $params = ['email' => $email, 'timestamp' => $timestamp, 'aud' => $code, 'cpsu_sig' => SsoSigner::sign("{$email}|{$timestamp}|{$code}")];
        } else {
            return $this->url;
        }

        return $this->url.(str_contains($this->url, '?') ? '&' : '?').http_build_query($params);
    }

    /**
     * Shape used by directory and dashboard cards. The real URL is not sent: launches go through the audited route.
     *
     * @param  array<mixed>  $favoriteIds  ids as returned by pluck(); drivers may return int or string
     * @return array<string, mixed>
     */
    public function toCard(array $favoriteIds = []): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
            'status' => $this->status,
            'category' => $this->category?->name,
            'integration_method' => $this->integration_method,
            'is_favorite' => in_array($this->id, $favoriteIds), // loose on purpose: "5" == 5
            'is_new' => (bool) $this->created_at?->gt(now()->subDays(14)),
        ];
    }
}
