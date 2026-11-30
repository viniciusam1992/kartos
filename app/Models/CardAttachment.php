<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardAttachment extends Model
{
    /* Imagens que podem ser exibidas inline; SVG e demais tipos viram download. */
    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    /* Vídeos exibidos no player inline; os demais tipos viram download. */
    public const VIDEO_MIMES = ['video/mp4', 'video/webm', 'video/quicktime', 'video/ogg'];

    protected $fillable = [
        'card_id',
        'user_id',
        'original_name',
        'stored_name',
        'mime_type',
        'size',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class)->withoutGlobalScope('active');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isImage(): bool
    {
        return in_array($this->mime_type, self::IMAGE_MIMES, true);
    }

    public function isVideo(): bool
    {
        return in_array($this->mime_type, self::VIDEO_MIMES, true);
    }

    public function path(): string
    {
        return 'card-attachments/' . $this->stored_name;
    }

    public function boardIgnoringArchive(): ?Board
    {
        return $this->card?->columnIgnoringArchive()?->board;
    }

    public function disk(): string
    {
        return 'local';
    }

    public function url(): string
    {
        return route('attachments.show', $this);
    }

    public function sizeLabel(): string
    {
        if ($this->size >= 1048576) {
            return number_format($this->size / 1048576, 2) . ' MB';
        }

        if ($this->size >= 1024) {
            return number_format($this->size / 1024, 0) . ' KB';
        }

        return $this->size . ' B';
    }
}