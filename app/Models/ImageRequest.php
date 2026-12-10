<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ImageRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    /** Derived status (not stored): a pending request whose link has lapsed. */
    public const DISPLAY_EXPIRED = 'expired';

    /** Filter only (not a status): active links the customer has not opened yet. */
    public const DISPLAY_UNOPENED = 'unopened';

    public const MAX_FILES = 10;

    /** Videos are big, so they get their own, tighter limit inside MAX_FILES. */
    public const MAX_VIDEOS = 3;

    /** @var array<string, string> */
    public const LOCALES = ['en' => 'English', 'hi' => 'हिन्दी', 'es' => 'Español'];

    protected $fillable = [
        'customer_id', 'ticket_number',
        'note', 'customer_note', 'status', 'expires_at', 'received_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'received_at' => 'datetime',
            'first_opened_at' => 'datetime',
            'last_opened_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $request) {
            $request->uuid ??= (string) Str::uuid();
        });
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<ImageUpload, $this> */
    public function uploads(): HasMany
    {
        return $this->hasMany(ImageUpload::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /** Can the customer still add photos through the link? */
    public function isOpen(): bool
    {
        return $this->status !== self::STATUS_CANCELLED && ! $this->isExpired();
    }

    public function displayStatus(): string
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return self::STATUS_CANCELLED;
        }
        if ($this->status === self::STATUS_RECEIVED) {
            return self::STATUS_RECEIVED;
        }

        return $this->isExpired() ? self::DISPLAY_EXPIRED : self::STATUS_PENDING;
    }

    public function publicUrl(): string
    {
        return route('public.show', $this->uuid);
    }

    /**
     * Text the agent copies and sends to the customer, short enough for a single SMS (160 characters
     * including the link). The page itself lets them pick their language.
     */
    public function shareMessage(): string
    {
        return 'Lunex Support: please send photos or a video of the error here: '.$this->publicUrl();
    }

    /**
     * Registers that the customer opened the link. The first time is kept; every call refreshes the last
     * activity, but the visit counter only goes up when the previous activity was at least 30 minutes ago,
     * so switching language or reloading doesn't inflate it.
     */
    public function recordOpen(): void
    {
        $now = now();
        $newVisit = $this->last_opened_at === null || $this->last_opened_at->lte($now->copy()->subMinutes(30));

        $changes = ['last_opened_at' => $now];
        if ($this->first_opened_at === null) {
            $changes['first_opened_at'] = $now;
        }

        $this->newQuery()->whereKey($this->getKey())->increment('open_count', $newVisit ? 1 : 0, $changes);
    }

    /** Has the customer seen the page? Requests that already received files count as opened even if they predate tracking. */
    public function wasOpened(): bool
    {
        return $this->first_opened_at !== null || $this->received_at !== null;
    }

    public function firstOpenedAt(): ?\Illuminate\Support\Carbon
    {
        return $this->first_opened_at ?? $this->received_at;
    }

    public function remainingSlots(): int
    {
        return max(0, self::MAX_FILES - $this->uploads()->count());
    }

    public function remainingVideoSlots(): int
    {
        return max(0, self::MAX_VIDEOS - $this->uploads()->where('mime_type', 'like', 'video/%')->count());
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('ticket_number', 'like', $like)
                ->orWhere('customer_id', 'like', $like);
        });
    }

    public function scopeWithDisplayStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            self::STATUS_PENDING => $query->where('status', self::STATUS_PENDING)->where('expires_at', '>', now()),
            self::DISPLAY_EXPIRED => $query->where('status', self::STATUS_PENDING)->where('expires_at', '<=', now()),
            self::DISPLAY_UNOPENED => $query->where('status', self::STATUS_PENDING)->where('expires_at', '>', now())->whereNull('first_opened_at'),
            self::STATUS_RECEIVED, self::STATUS_CANCELLED => $query->where('status', $status),
            default => $query,
        };
    }
}
