<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class System extends Model
{
    protected $fillable = [
        'board_id',
        'name',
        'color',
        'emoji',
        'icon',
    ];

    public function iconUrl(): string
    {
        if (! $this->icon) {
            return '';
        }

        return Storage::disk('public')->url('favicons/' . $this->icon);
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }
}