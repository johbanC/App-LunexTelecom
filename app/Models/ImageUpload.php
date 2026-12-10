<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImageUpload extends Model
{
    protected $fillable = ['image_request_id', 'path', 'original_name', 'mime_type', 'size'];

    public function isVideo(): bool
    {
        return str_starts_with($this->mime_type, 'video/');
    }

    /** @return BelongsTo<ImageRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ImageRequest::class, 'image_request_id');
    }
}
