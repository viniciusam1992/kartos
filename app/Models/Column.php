<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Column extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('active', function (Builder $builder) {
            $builder->whereNull('archived_at');
        });
    }

    protected $fillable = [
        'board_id',
        'name',
        'emoji',
        'position',
        'auto_sort_priority',
        'archived_at',
    ];

    protected $attributes = [
        'auto_sort_priority' => true,
    ];

    protected function casts(): array
    {
        return [
            'auto_sort_priority' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function automations(): HasMany
    {
        return $this->hasMany(ColumnAutomation::class)->orderBy('id');
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class)->orderBy('position');
    }
}