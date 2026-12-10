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

    /** Videos are big, so they get their own, tighter limit inside MAX_FILES. */
    public const MAX_VIDEOS = 3;

    /** @var array<string, string> */
    public const LOCALES = ['en' => 'English', 'hi' => 'हिन्दी', 'es' => 'Español'];

    /**
     * Ready-made instructions the agent can tick. The English text is also the translation key
     * (lang/es.json, lang/hi.json), so the customer reads them in the language they picked.
     * The Spanish label is only for the agent's panel.
     *
     * @var array<string, array{label: string, text: string}>
     */
    public const PRESETS = [
        'error_screen' => [
            'label' => 'Foto del mensaje de error en la pantalla',
            'text' => 'Please send a photo of the error message on the screen.',
        ],
        'whole_device' => [
            'label' => 'Foto de toda la máquina o equipo',
            'text' => 'Please send a photo of the whole machine or device.',
        ],
        'device_label' => [
            'label' => 'Foto de la etiqueta (modelo y número de serie)',
            'text' => 'Please send a photo of the label on the device (model and serial number).',
        ],
        'cables' => [
            'label' => 'Foto de los cables y conexiones',
            'text' => 'Please send a photo of the cables and connections of the device.',
        ],
        'receipt' => [
            'label' => 'Foto del recibo o comprobante de la transacción',
            'text' => 'Please send a photo of your receipt or transaction confirmation.',
        ],
        'video_problem' => [
            'label' => 'Video corto del problema ocurriendo',
            'text' => 'Please record a short video showing the problem as it happens.',
        ],
    ];

    protected $fillable = [
        'customer_id', 'ticket_number',
        'note', 'note_presets', 'customer_note', 'status', 'expires_at', 'received_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'note_presets' => 'array',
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

    /** Text the agent copies and sends to the customer. The page itself lets them pick their language. */
    public function shareMessage(): string
    {
        return 'Hello! To help you with your case, please upload photos or a short video of the error or the screen using this secure link: '
            .$this->publicUrl();
    }

    /** English texts of the ticked presets, in catalogue order, ignoring unknown keys. @return list<string> */
    public function presetTexts(): array
    {
        $ticked = $this->note_presets ?? [];

        return collect(self::PRESETS)
            ->filter(fn ($preset, $key) => in_array($key, $ticked, true))
            ->map(fn ($preset) => $preset['text'])
            ->values()
            ->all();
    }

    /** Spanish labels of the ticked presets, for the agent's panel. @return list<string> */
    public function presetLabels(): array
    {
        $ticked = $this->note_presets ?? [];

        return collect(self::PRESETS)
            ->filter(fn ($preset, $key) => in_array($key, $ticked, true))
            ->map(fn ($preset) => $preset['label'])
            ->values()
            ->all();
    }

    public function hasInstructions(): bool
    {
        return filled($this->note) || $this->presetTexts() !== [];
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
            self::STATUS_RECEIVED, self::STATUS_CANCELLED => $query->where('status', $status),
            default => $query,
        };
    }
}
