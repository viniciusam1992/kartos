<?php

namespace App\Models;

use App\Enums\BoardPermission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Card extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('active', function (Builder $builder) {
            $builder->whereNull('archived_at');
        });
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return $query->withoutGlobalScope('active')->where($field ?? $this->getRouteKeyName(), $value);
    }

    protected $fillable = [
        'column_id',
        'title',
        'description',
        'branch',
        'position',
        'due_date',
        'start_date',
        'system_id',
        'priority_id',
        'type_id',
        'is_done',
        'is_version',
        'done_at',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
            'is_version' => 'boolean',
            'due_date' => 'date',
            'start_date' => 'date',
            'done_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(Column::class);
    }

    public function boardId(): ?int
    {
        return $this->column()->withoutGlobalScope('active')->value('board_id');
    }

    public function columnIgnoringArchive(): ?Column
    {
        return $this->column()->withoutGlobalScope('active')->first();
    }

    /** Cartao travado para edicao: concluido ou arquivado. */
    public function isLocked(): bool
    {
        return $this->is_done || $this->archived_at !== null;
    }

    public function board(): HasOneThrough
    {
        return $this->hasOneThrough(Board::class, Column::class, 'id', 'id', 'column_id', 'board_id');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->wherePivot('role', 'developer')->withTimestamps();
    }

    public function testers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->wherePivot('role', 'tester')->withTimestamps();
    }

    /** Vinculo do usuario com o cartao: desenvolvedor ou testador. */
    public function hasPerson(User $user): bool
    {
        return $this->assignees->contains('id', $user->id)
            || $this->testers->contains('id', $user->id);
    }

    /**
     * Regra base do quadro: editar cartao/tarefa.
     * So o admin edita dados da tarefa/versao.
     */
    public function canBeEditedBy($user, $board): bool
    {
        if (! $user) {
            return false;
        }

        $board = $board ?? $this->columnIgnoringArchive()?->board;

        if (! $board) {
            return false;
        }

        return $board->isAdmin($user);
    }


    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function system(): BelongsTo
    {
        return $this->belongsTo(System::class);
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CardComment::class)->with(['user:id,name,email,avatar_path']);
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(CardChecklistItem::class)->orderBy('position');
    }

    /**
     * Tarefas concluidas que compoem esta versao.
     */
    public function versionTasks(): BelongsToMany
    {
        return $this->belongsToMany(Card::class, 'card_version_tasks', 'version_card_id', 'task_card_id')
            ->withTimestamps();
    }

    /**
     * Versoes das quais esta tarefa faz parte.
     */
    public function versions(): BelongsToMany
    {
        return $this->belongsToMany(Card::class, 'card_version_tasks', 'task_card_id', 'version_card_id')
            ->withTimestamps();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CardAttachment::class)->with('user:id,name')->latest();
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }
}
