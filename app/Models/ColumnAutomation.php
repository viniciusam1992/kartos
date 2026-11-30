<?php

namespace App\Models;

use App\Enums\AutomationAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColumnAutomation extends Model
{
    protected $fillable = [
        'column_id',
        'action',
        'offset',
        'tag_id',
    ];

    protected function casts(): array
    {
        return [
            'action' => AutomationAction::class,
            'offset' => 'integer',
        ];
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(Column::class);
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class);
    }

    /**
     * Plain-language sentence describing what this rule does to a card.
     */
    public function preview(): string
    {
        return $this->action->preview($this->offset, $this->tag?->name);
    }
}
