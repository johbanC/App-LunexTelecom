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

    public const MAX_FILES = 10;

    /** @var array<string, string> */
    public const LOCALES = ['en' => 'English', 'hi' => 'हिन्दी', 'es' => 'Español'];

    protected $fillable = [
        'customer_id', 'ticket_number', 'customer_name', 'customer_phone',
        'note', 'customer_note', 'locale', 'status', 'expires_at', 'received_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'received_at' => 'datetime',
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

    /** Text the agent copies and sends to the customer, in the customer's language. */
    public function shareMessage(): string
    {
        $messages = [
            'en' => 'Hello! To help you with your case, please upload photos of the error or the screen using this secure link: ',
            'es' => '¡Hola! Para ayudarte con tu caso, sube las fotos del error o de la pantalla en este enlace seguro: ',
            'hi' => 'नमस्ते! आपकी मदद के लिए, कृपया इस सुरक्षित लिंक पर त्रुटि या स्क्रीन की फोटो अपलोड करें: ',
        ];

        return ($messages[$this->locale] ?? $messages['en']).$this->publicUrl();
    }

    public function remainingSlots(): int
    {
        return max(0, self::MAX_FILES - $this->uploads()->count());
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
                ->orWhere('customer_id', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('customer_phone', 'like', $like);
        });
    }

    public function scopeWithDisplayStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            self::STATUS_PENDING => $query->where('status', self::STATUS_PENDING)->where('expires_at', '>', now()),
            self::DISPLAY_EXPIRED => $query->where('status', self::STATUS_PENDING)->where('expires_at', '<=', now()),
            self::STATUS_RECEIVED, self::STATUS_CANCELLED => $query->where('status', $status),
            default => $query,
        };
    }
}
