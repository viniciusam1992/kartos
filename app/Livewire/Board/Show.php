<?php

namespace App\Livewire\Board;

use App\Enums\AutomationAction;
use App\Enums\BoardPermission;
use App\Events\BoardUpdated;
use App\Events\NotificationReceived;
use App\Models\Board;
use App\Models\Card;
use App\Models\CardActionLog;
use App\Models\CardAttachment;
use App\Models\CardChecklistItem;
use App\Models\CardComment;
use App\Models\Column;
use App\Models\Tag;
use App\Models\User;
use App\Notifications\AttachmentAdded;
use App\Notifications\CardAssignment;
use App\Notifications\DescriptionChanged;
use App\Notifications\Mentioned;
use App\Notifications\ReactionReceived;
use App\Support\CardActivity;
use App\Support\Mentions;
use DateTimeInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use WithFileUploads;

    /* Anexo aceito no upload. Tudo que nao for imagem raster vira download. */
    private const ATTACHMENT_MIMES = 'jpg,jpeg,png,gif,webp,mp4,webm,mov,ogv,pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,zip,rar,7z,txt,csv';

    #[Layout('layouts.app')]
    #[Title('app.titles.board')]
    public Board $board;

    public ?string $newColumnName = null;

    public ?string $newColumnEmoji = null;

    public ?int $newColumnAfterId = null;

    public ?int $editingColumnId = null;

    public ?string $editingColumnName = null;

    public ?string $editingColumnEmoji = null;

    public ?int $automationColumnId = null;

    public ?string $automationAction = null;

    public bool $showBoardEditModal = false;

    public string $editBoardName = '';

    public string $editBoardDescription = '';

    public bool $showCardLogModal = false;

    public ?int $cardLogCardId = null;

    /** @var array<int, array<string, mixed>> */
    public array $cardLogEntries = [];

    public int $automationOffset = 0;

    /** @var array<int, int|string> */
    public array $automationTagIds = [];

    public bool $showListModal = false;

    public ?int $creatingColumnId = null;

    public ?int $editingCardId = null;

    public string $cardTitle = '';

    public string $cardDescription = '';

    public ?string $cardBranch = '';

    public ?string $cardDueDate = null;

    public ?string $cardStartDate = null;

    public array $cardAssignees = [];

    public array $cardTesters = [];

    public array $cardTagIds = [];

    public ?int $cardSystemId = null;

    public ?int $cardPriorityId = null;

    public ?int $cardTypeId = null;

    public array $versionTaskIds = [];

    /** Tarefas vinculadas (inclusive arquivadas) formatadas para o seletor. */
    public array $versionLinkedTasks = [];

    /* O modal de versao e enxuto: so coluna, titulo, descricao, responsavel,
       data da versao, checklist e as tarefas. Abre como criacao quando
       editingVersionId e null, senao edita a versao. */
    public ?int $editingVersionId = null;

    /* So o clique em Remover/Adicionar mexe nas tarefas: o autosave dos outros
       campos nao pode reescrever o vinculo com a lista que o navegador tem. */
    private bool $versionTasksDirty = false;

    public ?int $versionColumnId = null;

    public string $versionTitle = '';

    public string $versionDescription = '';

    public array $versionAssignees = [];

    public ?string $versionDate = null;

    public array $versionChecklist = [];

    public ?string $editingVersionChecklistItemId = null;

    public string $editingVersionChecklistItemBody = '';

    public bool $showArchivedVersionsModal = false;

    public array $archivedVersions = [];

    public array $cardComments = [];

    public bool $commentsOldestFirst = false;

    public string $newComment = '';

    public ?int $editingCommentId = null;

    public string $editingCommentBody = '';

    public ?int $replyingToCommentId = null;

    public string $replyComment = '';

    public array $cardChecklist = [];

    public string $newChecklistItem = '';

    public ?int $editingChecklistItemId = null;

    public string $editingChecklistItemBody = '';

    public array $cardAttachments = [];

    public array $pendingChecklist = [];

    public array $pendingAttachments = [];

    public $newCardAttachment = null;

    public $newWallpaper = null;

    public bool $showArchivedModal = false;

    public array $archivedCards = [];

    public string $archivedSearch = '';

    public ?string $archivedLastAt = null;

    public ?int $archivedLastId = null;

    public bool $archivedHasMore = false;

    public bool $showArchivedColumnsModal = false;

    public array $archivedColumns = [];

    public bool $showArchivedColumnCardsModal = false;

    public array $archivedColumnCards = [];

    public ?string $archivedColumnCardsTitle = null;

    public bool $showMovePanel = false;

    public ?int $moveTargetBoardId = null;

    public ?int $moveTargetColumnId = null;

    public function mount(Board $board, ?Card $card = null)
    {
        Gate::authorize('view', $board);

        $this->board = $board->load([
            'users:id,name,email,avatar_path',
            'tags',
            'systems',
            'priorities',
            'types',
            'columns.cards' => fn ($query) => $query->whereNull('archived_at')->withCount(['comments', 'attachments']),
            'columns.cards.assignees:id,name,email,avatar_path',
            'columns.cards.testers:id,name,email,avatar_path',
            'columns.cards.tags',
            'columns.cards.system',
            'columns.cards.priority',
            'columns.cards.type',
            'columns.cards.checklistItems',
            'columns.cards.attachments.user:id,name',
            'columns.automations.tag',
        ]);

        if ($card) {
            abort_unless($card->boardId() === $board->id, 403);

            if ($card->is_version) {
                $this->openEditVersion($card->id);
                $this->dispatch('version-modal-open');

                return;
            }

            $this->fillEditCard($card);
        }
    }

    public function openCreateListModal()
    {
        Gate::authorize('create', [Column::class, $this->board]);

        $this->showListModal = true;
        $this->newColumnName = '';
        $this->newColumnEmoji = null;
        // mesma ordem do select do modal (por position), para o campo abrir
        // com a primeira opcao marcada
        $this->newColumnAfterId = $this->board->columns->sortBy('position')->first()?->id;
        $this->resetValidation();
    }

    public function closeListModal()
    {
        $this->showListModal = false;
        $this->newColumnName = '';
        $this->newColumnEmoji = null;
        $this->newColumnAfterId = null;
        $this->resetValidation();
    }

    public function createColumn()
    {
        Gate::authorize('create', [Column::class, $this->board]);

        $validated = $this->validate([
            'newColumnName' => ['required', 'string', 'max:255'],
            'newColumnEmoji' => ['nullable', 'string', 'max:16'],
            'newColumnAfterId' => ['nullable', 'integer'],
        ]);

        $afterColumn = $validated['newColumnAfterId']
            ? Column::where('board_id', $this->board->id)->find($validated['newColumnAfterId'])
            : null;

        $columns = $this->board->columns()->orderBy('position')->get();

        if ($afterColumn && $columns->contains('id', $afterColumn->id)) {
            $insertIndex = $columns->search(fn ($col) => $col->id === $afterColumn->id) + 1;
        } else {
            $insertIndex = $columns->count();
        }

        $position = $columns->get($insertIndex)?->position
            ?? ($columns->max('position') ?? -1) + 1;

        Column::where('board_id', $this->board->id)
            ->where('position', '>=', $position)
            ->increment('position');

        $this->board->columns()->create([
            'name' => $validated['newColumnName'],
            'emoji' => $validated['newColumnEmoji'] ?: null,
            'position' => $position,
        ]);

        $this->reset('newColumnName', 'newColumnEmoji', 'newColumnAfterId');
        $this->showListModal = false;

        $this->board->refresh()->load([
            'columns.cards' => fn ($query) => $query->whereNull('archived_at')->withCount(['comments', 'attachments']),
            'columns.cards.assignees:id,name,email,avatar_path',
            'columns.cards.testers:id,name,email,avatar_path',
        ]);

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.column_created'));
    }

    public function startEditColumn(Column $column)
    {
        $this->editingColumnId = $column->id;
        $this->editingColumnName = $column->name;
        $this->editingColumnEmoji = $column->emoji;
        $this->resetValidation();
    }

    public function closeEditListModal()
    {
        $this->reset('editingColumnId', 'editingColumnName', 'editingColumnEmoji');
        $this->resetValidation();
    }

    public function updateColumn()
    {
        $column = Column::findOrFail($this->editingColumnId);

        Gate::authorize('update', $column);

        $validated = $this->validate([
            'editingColumnName' => ['required', 'string', 'max:255'],
            'editingColumnEmoji' => ['nullable', 'string', 'max:16'],
        ]);

        $column->update([
            'name' => $validated['editingColumnName'],
            'emoji' => $validated['editingColumnEmoji'] ?: null,
        ]);

        $this->closeEditListModal();
        $this->refreshBoardCards();

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.column_renamed'));
    }

    public function startEditColumnAutomation(int $columnId)
    {
        $column = $this->boardColumn($columnId);
        Gate::authorize('update', $column);

        $this->automationColumnId = $column->id;
        $this->reset('automationAction', 'automationOffset', 'automationTagIds');
        $this->refreshBoardAutomations();
        $this->resetValidation();
    }

    public function closeColumnAutomationModal()
    {
        $this->reset('automationColumnId', 'automationAction', 'automationOffset', 'automationTagIds');
        $this->resetValidation();
    }

    public function addColumnAutomation()
    {
        $column = $this->boardColumn($this->automationColumnId);
        Gate::authorize('update', $column);

        $action = AutomationAction::tryFrom($this->automationAction ?? '');
        $rules = [
            'automationAction' => ['required', Rule::in(AutomationAction::values())],
            'automationOffset' => ['nullable', 'integer', 'between:0,365'],
            'automationTagIds' => [$action?->needsTag() ? 'required' : 'nullable', 'array'],
            'automationTagIds.*' => [
                'integer',
                Rule::exists('tags', 'id')->where('board_id', $this->board->id),
            ],
        ];

        $validated = $this->validate($rules, [
            'automationTagIds.required' => __('app.automation.tag_required'),
        ]);

        $action = AutomationAction::from($validated['automationAction']);

        if ($action->needsTag()) {
            $tagIds = collect($validated['automationTagIds'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            $existing = $column->automations()
                ->where('action', $action->value)
                ->whereIn('tag_id', $tagIds)
                ->pluck('tag_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $tagIds = $tagIds->reject(fn ($id) => in_array($id, $existing, true))->values();

            if ($tagIds->isEmpty()) {
                $this->addError('automationTagIds', __('app.automation.duplicate'));

                return;
            }

            $rows = $tagIds->map(fn ($id) => [
                'column_id' => $column->id,
                'action' => $action->value,
                'offset' => 0,
                'tag_id' => $id,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all();

            $column->automations()->insert($rows);
        } else {
            if ($column->automations()->where('action', $action->value)->exists()) {
                $this->addError('automationAction', __('app.automation.duplicate'));

                return;
            }

            $column->automations()->create([
                'action' => $action->value,
                'offset' => $action->needsOffset() ? (int) ($validated['automationOffset'] ?? 0) : 0,
                'tag_id' => null,
            ]);
        }

        $this->reset('automationAction', 'automationOffset', 'automationTagIds');
        $this->resetValidation();
        $this->refreshBoardAutomations();

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.automation.added'));
    }

    public function removeColumnAutomation(int $automationId)
    {
        $column = $this->boardColumn($this->automationColumnId);
        Gate::authorize('update', $column);

        abort_unless($column->automations()->whereKey($automationId)->exists(), 403);

        $column->automations()->whereKey($automationId)->delete();

        $this->refreshBoardAutomations();

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.automation.removed'));
    }

    public function getColumnAutomationOptionsProperty(): array
    {
        return collect(AutomationAction::cases())
            ->mapWithKeys(fn (AutomationAction $case) => [$case->value => $case->label()])
            ->all();
    }

    private function boardColumn(?int $columnId): Column
    {
        abort_if($columnId === null, 422);

        $column = Column::findOrFail($columnId);

        abort_unless($column->board_id === $this->board->id, 403);

        return $column;
    }

    private function canEditCardFully(Card $card, $user = null): bool
    {
        $user = $user ?? Auth::user();
        $board = $card->columnIgnoringArchive()?->board ?? $this->board;
        return $board->isAdmin($user) || $board->userCan($user, BoardPermission::EDIT_CARD);
    }

    private function canEditCardLimited(Card $card, $user = null): bool
    {
        $user = $user ?? Auth::user();
        $board = $card->columnIgnoringArchive()?->board ?? $this->board;
        if ($board->isAdmin($user) || $board->userCan($user, BoardPermission::EDIT_CARD)) {
            return true;
        }
        return $card->assignees()->whereKey($user->id)->exists()
            || $card->testers()->whereKey($user->id)->exists();
    }

    private function canEditVersionTasks(Card $version, $user = null): bool
    {
        $user = $user ?? Auth::user();
        $board = $version->columnIgnoringArchive()?->board ?? $this->board;
        if ($board->isAdmin($user) || $board->userCan($user, BoardPermission::EDIT_CARD)) {
            return true;
        }
        // "responsável" = assignee
        return $version->assignees()->whereKey($user->id)->exists();
    }

    public function deleteColumn(Column $column)
    {
        Gate::authorize('delete', $column);

        $column->delete();

        $this->board->refresh()->load([
            'columns.cards' => fn ($query) => $query->whereNull('archived_at')->withCount(['comments', 'attachments']),
            'columns.cards.assignees:id,name,email,avatar_path',
            'columns.cards.tags',
            'columns.cards.system',
            'columns.cards.priority',
            'columns.cards.type',
            'columns.cards.checklistItems',
        ]);

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.column_deleted'));
    }

    public function archiveColumnCards(Column $column)
    {
        abort_unless($column->board_id === $this->board->id, 403);
        Gate::authorize('delete', $column);

        $cards = Card::withoutGlobalScope('active')
            ->where('column_id', $column->id)
            ->whereNull('archived_at')
            ->get();

        $archivedAt = now();
        foreach ($cards as $card) {
            $card->update(['archived_at' => $archivedAt]);
            CardActivity::record($card, 'archived');
        }

        $count = $cards->count();

        $this->refreshBoardCards();

        $this->syncUrl();

        if ($count === 0) {
            $this->broadcastBoardUpdated();

            $this->dispatch('toast', type: 'info', message: __('app.board.column_cards_archived_none'));

            return;
        }

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.column_cards_archived', ['count' => $count]));
    }

    public function toggleColumnAutoSort(int $columnId)
    {
        $column = Column::findOrFail($columnId);

        Gate::authorize('update', $column);

        $column->update(['auto_sort_priority' => ! $column->auto_sort_priority]);

        $this->broadcastBoardUpdated();

        $this->dispatch(
            'toast',
            type: 'success',
            message: $column->auto_sort_priority
                ? __('app.board.column_auto_sort_enabled')
                : __('app.board.column_auto_sort_disabled')
        );
    }

    public function moveColumn(int $columnId, string $direction)
    {
        abort_unless(in_array($direction, ['left', 'right'], true), 422);

        $column = Column::findOrFail($columnId);

        Gate::authorize('update', $column);

        $columns = Column::where('board_id', $this->board->id)
            ->orderBy('position')
            ->pluck('id')
            ->values();

        $currentIndex = $columns->search($column->id);

        $swapIndex = $direction === 'left'
            ? $currentIndex - 1
            : $currentIndex + 1;

        if ($currentIndex === false || ! $columns->has($swapIndex)) {
            return;
        }

        $swapId = $columns[$swapIndex];

        $current = Column::find($column->id);
        $swap = Column::find($swapId);

        $currentPos = $current->position;
        $swapPos = $swap->position;

        $current->updateQuietly(['position' => $swapPos]);
        $swap->updateQuietly(['position' => $currentPos]);

        $this->refreshBoardCards();

        $this->broadcastBoardUpdated();

        $this->syncUrl();
    }

    public function setWallpaper(string $wallpaper)
    {
        Gate::authorize('manageWallpaper', $this->board);

        if (! array_key_exists($wallpaper, $this->wallpaperOptions)) {
            return;
        }

        if ($this->board->wallpaper_image_path) {
            Storage::disk('public')->delete($this->board->wallpaper_image_path);
        }

        $this->board->update([
            'wallpaper' => $wallpaper ?: null,
            'wallpaper_image_path' => null,
            'wallpaper_is_dark' => false,
        ]);

        $this->board->refresh();

        $this->applyWallpaperToBrowser();

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.wallpaper_updated'));
    }

    public function uploadWallpaper(bool $isDark = false)
    {
        Gate::authorize('manageWallpaper', $this->board);

        $this->validate([
            'newWallpaper' => ['required', 'image', 'mimes:jpeg,png,webp,gif', 'max:10240'],
        ]);

        $file = $this->newWallpaper;
        $storedName = $file->hashName();
        $path = $file->storeAs('board-wallpapers', $storedName, 'public');

        if ($this->board->wallpaper_image_path) {
            Storage::disk('public')->delete($this->board->wallpaper_image_path);
        }

        $this->board->update([
            'wallpaper' => 'custom',
            'wallpaper_image_path' => $path,
            'wallpaper_is_dark' => $isDark,
        ]);

        $this->board->refresh();
        $this->reset('newWallpaper');

        $this->applyWallpaperToBrowser();

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.wallpaper_updated'));
    }

    public function removeWallpaperImage()
    {
        Gate::authorize('manageWallpaper', $this->board);

        if ($this->board->wallpaper_image_path) {
            Storage::disk('public')->delete($this->board->wallpaper_image_path);
        }

        $this->board->update([
            'wallpaper' => 'none',
            'wallpaper_image_path' => null,
            'wallpaper_is_dark' => false,
        ]);

        $this->board->refresh();

        $this->applyWallpaperToBrowser();

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.wallpaper_updated'));
    }

    /**
     * O wallpaper vive em document.body, fora do morphed do Livewire. Sem isto
     * o banco atualiza e a tela so muda no proximo F5.
     */
    private function applyWallpaperToBrowser(): void
    {
        $wallpaper = $this->board->wallpaper && $this->board->wallpaper !== 'none'
            ? $this->board->wallpaper
            : null;

        $this->js('window.kanbanApplyWallpaper', $wallpaper, $this->board->wallpaperImageUrl());
    }

    public function getWallpaperOptionsProperty(): array
    {
        return Lang::get('app.board.wallpaper_options');
    }

    public function openBoardEdit(): void
    {
        Gate::authorize('update', $this->board);

        $this->editBoardName = $this->board->name;
        $this->editBoardDescription = $this->board->description ?? '';
        $this->resetValidation();
        $this->showBoardEditModal = true;
        $this->dispatch('board-edit-open');
    }

    public function closeBoardEdit(): void
    {
        $this->showBoardEditModal = false;
        $this->resetValidation();
    }

    public function saveBoard(): void
    {
        Gate::authorize('update', $this->board);

        $validated = $this->validate([
            'editBoardName' => ['required', 'string', 'max:255'],
            'editBoardDescription' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->board->update([
            'name' => $validated['editBoardName'],
            'description' => $validated['editBoardDescription'] ?: null,
        ]);

        $this->board->refresh();
        $this->showBoardEditModal = false;
        $this->dispatch('toast', type: 'success', message: __('app.dashboard.board_updated'));
    }

    public function openCardLog(?int $cardId = null): void
    {
        $id = $cardId ?: ($this->editingCardId ?? $this->editingVersionId);
        $card = Card::withoutGlobalScope('active')->findOrFail($id);
        abort_unless($card->boardId() === $this->board->id, 403);
        Gate::authorize('viewHistory', $card);

        $this->cardLogCardId = $card->id;
        $this->loadCardLogEntries($card->id);
        $this->showCardLogModal = true;
    }

    private function loadCardLogEntries(int $cardId): void
    {
        $this->cardLogEntries = CardActionLog::query()
            ->where('card_id', $cardId)
            ->with('user:id,name,avatar_path')
            ->latest('created_at')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (CardActionLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'meta' => $log->meta ?? [],
                'actor' => $log->user?->name ?? '—',
                'actor_avatar' => $log->user?->hasAvatar() ? $log->user->avatarUrl() : null,
                'created_at' => $log->created_at?->format('d/m/Y H:i'),
            ])
            ->all();
    }

    public function closeCardLog(): void
    {
        $this->showCardLogModal = false;
        $this->cardLogCardId = null;
        $this->cardLogEntries = [];
    }

    /**
     * Remover alguem da lista e o mesmo que trocar a lista: o autosave so
     * escuta o hook updated(), que nao dispara quando o metodo mexe na
     * propriedade. Sem persistir aqui, o avatar some da tela e volta no
     * proximo load.
     */
    public function removeAssignee(int $userId)
    {
        $this->cardAssignees = array_values(array_diff($this->cardAssignees, [$userId]));
        $this->persistCardChanges();
    }

    public function removeTester(int $userId)
    {
        $this->cardTesters = array_values(array_diff($this->cardTesters, [$userId]));
        $this->persistCardChanges();
    }

    public function removeTag(int $tagId)
    {
        $this->cardTagIds = array_values(array_diff($this->cardTagIds, [$tagId]));
        $this->persistCardChanges();
    }

    public function openCreateCard(?int $columnId = null)
    {
        $columnId = $columnId ?? $this->board->columns()->orderBy('position')->value('id');

        if (! $columnId) {
            return;
        }

        $column = Column::findOrFail($columnId);

        Gate::authorize('create', [Card::class, $column]);

        $this->creatingColumnId = $column->id;
        $this->editingCardId = null;
        $this->cardTitle = '';
        $this->cardDescription = '';
        $this->cardBranch = '';
        $this->cardDueDate = null;
        $this->cardStartDate = null;
        $this->cardAssignees = [];
        $this->cardTesters = [];
        $this->cardSystemId = null;
        $this->cardPriorityId = null;
        $this->cardTypeId = null;
        $this->versionTaskIds = [];
        $this->versionLinkedTasks = [];
        $this->discardPendingAttachments();
        $this->resetValidation();
        $this->dispatch('card-modal-open');
    }

    /**
     * Abre o modal de versao em modo criacao. Apenas administradores do quadro
     * criam versoes.
     */
    public function openCreateVersion(?int $columnId = null)
    {
        abort_unless($this->board->isAdmin(Auth::user()), 403);

        $columnId = $columnId ?? $this->board->columns()->orderBy('position')->value('id');

        if (! $columnId) {
            return;
        }

        // Mesmo reset do fechamento: nada do modal de edicao pode sobrar.
        $this->resetVersionForm();

        $this->versionColumnId = Column::where('board_id', $this->board->id)->findOrFail($columnId)->id;

        $this->dispatch('version-modal-open');
    }

    /**
     * Abre o modal de versao em modo edicao, com os dados da versao.
     */
    public function openEditVersion(int $cardId)
    {
        $version = Card::withoutGlobalScope('active')->findOrFail($cardId);

        abort_unless($version->is_version && $version->boardId() === $this->board->id, 403);
        Gate::authorize('view', $version);

        $this->resetValidation();
        $this->reset('versionColumnId', 'versionTitle', 'versionDescription', 'versionAssignees', 'versionDate', 'versionChecklist', 'versionTaskIds', 'versionLinkedTasks', 'showMovePanel', 'moveTargetColumnId');

        $this->pruneReopenedVersionTasks($version);
        $this->versionLinkedTasks = $this->linkedVersionTasks($version);

        $this->editingVersionId = (int) $version->id;
        $this->versionColumnId = $version->column_id;
        $this->versionTitle = $version->title;
        $this->versionDescription = $version->description ?? '';
        $this->versionDate = $version->due_date?->toDateString();
        $this->versionAssignees = $version->assignees()->pluck('users.id')->map(fn (int $id) => $id)->all();
        $this->versionTaskIds = $version->versionTasks()->withoutGlobalScope('active')->pluck('cards.id')->map(fn (int $id) => $id)->all();
        $this->refreshVersionChecklist($version);
        $this->syncUrl($version);
    }

    public function closeVersionModal()
    {
        $this->resetVersionForm();

        $this->skipRender();

        $this->syncUrl();
    }

    private function resetVersionForm(): void
    {
        $this->reset('editingVersionId', 'versionColumnId', 'versionTitle', 'versionDescription', 'versionAssignees', 'versionDate', 'versionChecklist', 'versionTaskIds', 'versionLinkedTasks', 'editingVersionChecklistItemId', 'editingVersionChecklistItemBody', 'showMovePanel', 'moveTargetColumnId', 'showCardLogModal', 'cardLogCardId', 'cardLogEntries');

        $this->resetValidation();
    }

    private function refreshVersionChecklist(Card $version): void
    {
        $this->versionChecklist = $version->checklistItems()->orderBy('position')->get()->map(
            fn (CardChecklistItem $item) => [
                'id' => $item->id,
                'title' => $item->title,
                'is_done' => $item->is_done,
            ]
        )->values()->toArray();
    }

    /**
     * Cria ou grava a versao em edicao. A versao e um card normal com
     * is_version, mas so carrega os campos do modal enxuto.
     *
     * A selecao de tarefas vive no Alpine (o modal nao pode re-renderizar a
     * cada clique), entao os ids chegam aqui como argumento em vez de vir da
     * propriedade: um $wire.set durante o submit chegaria tarde demais.
     *
     * @param  array<int, int>|null  $versionTaskIds
     */
    public function saveVersion(?array $versionTaskIds = null)
    {
        if ($versionTaskIds !== null) {
            $this->versionTaskIds = $versionTaskIds;
        }

        $validated = $this->validate([
            'versionColumnId' => ['required', 'integer'],
            'versionTitle' => ['required', 'string', 'max:255'],
            'versionDescription' => ['nullable', 'string', 'max:10000'],
            'versionDate' => ['nullable', 'date'],
            'versionAssignees' => ['array'],
            'versionAssignees.*' => ['integer', 'exists:users,id'],
            'versionTaskIds' => ['array'],
            'versionTaskIds.*' => ['integer'],
        ]);

        $this->assertVersionTasks($this->versionTaskIds);
        $this->assertMembers($validated['versionAssignees']);

        $column = Column::findOrFail($validated['versionColumnId']);
        abort_unless($column->board_id === $this->board->id, 403);

        if ($this->editingVersionId !== null) {
            $version = Card::withoutGlobalScope('active')->findOrFail($this->editingVersionId);
            abort_unless($version->is_version && $version->boardId() === $this->board->id, 403);
            abort_if($version->archived_at !== null, 403);

            $canFull = $this->canEditCardFully($version);
            $canLimited = $this->canEditCardLimited($version);
            $canTasks = $this->canEditVersionTasks($version);
            abort_unless($canLimited || $canTasks, 403);

            $oldAssignees = $this->pivotIds($version, 'assignees');

            if ($canFull) {
                $oldDue = $version->due_date?->toDateString();
                $version->update([
                    'title' => $validated['versionTitle'],
                    'description' => $validated['versionDescription'],
                    'column_id' => $column->id,
                    'due_date' => $validated['versionDate'],
                ]);
                if ($oldDue !== ($validated['versionDate'] ?: null)) {
                    CardActivity::record($version, 'date_changed', [
                        'field' => 'version_date',
                        'from' => $oldDue,
                        'to' => $validated['versionDate'] ?: null,
                    ]);
                }
                $version->assignees()->syncWithPivotValues($validated['versionAssignees'], ['role' => 'developer']);
                $this->syncVersionTasks($version);
                $this->sendAssignmentNotifications($version, 'responsible', $oldAssignees, $validated['versionAssignees']);
            } else {
                $oldDue = $version->due_date?->toDateString();
                $version->update(['due_date' => $validated['versionDate']]);
                if ($oldDue !== ($validated['versionDate'] ?: null)) {
                    CardActivity::record($version, 'date_changed', [
                        'field' => 'version_date',
                        'from' => $oldDue,
                        'to' => $validated['versionDate'] ?: null,
                    ]);
                }
                if ($canTasks) {
                    $this->syncVersionTasks($version);
                }
            }

            $this->syncVersionChecklist($version);
            $this->resetVersionForm();
            $this->refreshBoardCards();
            $this->syncUrl();
            $this->broadcastBoardUpdated($version->id);
            $this->refreshSingleCard($version);
            $this->dispatch('toast', type: 'success', message: __('app.board.version_saved'));
            return;
        }

        Gate::authorize('createVersion', [Card::class, $column]);

        $version = DB::transaction(function () use ($column, $validated) {
            $lastPosition = $column->cards()->max('position') ?? -1;
            $version = $column->cards()->create([
                'title' => $validated['versionTitle'],
                'description' => $validated['versionDescription'],
                'due_date' => $validated['versionDate'],
                'is_version' => true,
                'position' => $lastPosition + 1,
            ]);
            $version->assignees()->syncWithPivotValues($validated['versionAssignees'], ['role' => 'developer']);
            $this->syncVersionTasks($version);
            $this->syncVersionChecklist($version);
            return $version;
        });

        if ($validated['versionDate']) {
            CardActivity::record($version, 'date_changed', [
                'field' => 'version_date',
                'from' => null,
                'to' => $validated['versionDate'],
            ]);
        }

        $this->sendAssignmentNotifications($version, 'responsible', [], $validated['versionAssignees']);
        $this->notifyMentionedInDescription($version, null, $validated['versionDescription']);
        $this->resetVersionForm();
        $this->refreshBoardCards();
        $this->syncUrl();
        $this->broadcastBoardUpdated($version->id);
        $this->dispatch('toast', type: 'success', message: __('app.board.version_created'));
    }

    public function addVersionChecklistItem()
    {
        $version = $this->editingVersionId ? Card::withoutGlobalScope('active')->find($this->editingVersionId) : null;
        abort_unless($version && $version->boardId() === $this->board->id, 403);
        Gate::authorize('manageChecklist', $version);

        $this->validate([
            'newChecklistItem' => ['required', 'string', 'max:255'],
        ]);

        $this->versionChecklist[] = [
            'id' => Str::uuid()->toString(),
            'title' => trim($this->newChecklistItem),
            'is_done' => false,
        ];

        $this->reset('newChecklistItem');

        $this->persistVersionChanges();
    }

    public function toggleVersionChecklistItem(string $itemId)
    {
        $version = $this->editingVersionId ? Card::withoutGlobalScope('active')->find($this->editingVersionId) : null;
        abort_unless($version && $version->boardId() === $this->board->id, 403);
        Gate::authorize('toggleChecklist', $version);

        $index = $this->versionChecklistIndex($itemId);

        if ($index === null) {
            return;
        }

        $this->versionChecklist[$index]['is_done'] = ! $this->versionChecklist[$index]['is_done'];

        $this->persistVersionChanges();
    }

    public function removeVersionChecklistItem(string $itemId)
    {
        $version = $this->editingVersionId ? Card::withoutGlobalScope('active')->find($this->editingVersionId) : null;
        abort_unless($version && $version->boardId() === $this->board->id, 403);
        Gate::authorize('manageChecklist', $version);

        $index = $this->versionChecklistIndex($itemId);

        if ($index === null) {
            return;
        }

        unset($this->versionChecklist[$index]);

        $this->versionChecklist = array_values($this->versionChecklist);

        $this->persistVersionChanges();
    }

    public function startEditVersionChecklistItem(string $itemId)
    {
        $version = $this->editingVersionId ? Card::withoutGlobalScope('active')->find($this->editingVersionId) : null;
        abort_unless($version && $version->boardId() === $this->board->id, 403);
        Gate::authorize('manageChecklist', $version);

        $index = $this->versionChecklistIndex($itemId);

        if ($index === null) {
            return;
        }

        $this->editingVersionChecklistItemId = (string) $this->versionChecklist[$index]['id'];
        $this->editingVersionChecklistItemBody = $this->versionChecklist[$index]['title'];
    }

    public function updateVersionChecklistItem()
    {
        $version = $this->editingVersionId ? Card::withoutGlobalScope('active')->find($this->editingVersionId) : null;
        abort_unless($version && $version->boardId() === $this->board->id, 403);
        Gate::authorize('manageChecklist', $version);

        if ($this->editingVersionChecklistItemId === null) {
            return;
        }

        $validated = $this->validate([
            'editingVersionChecklistItemBody' => ['required', 'string', 'max:255'],
        ]);

        $index = $this->versionChecklistIndex($this->editingVersionChecklistItemId);

        if ($index !== null) {
            $this->versionChecklist[$index]['title'] = trim($validated['editingVersionChecklistItemBody']);
        }

        $this->reset('editingVersionChecklistItemId', 'editingVersionChecklistItemBody');

        $this->persistVersionChanges();
    }

    public function cancelEditVersionChecklistItem()
    {
        $this->reset('editingVersionChecklistItemId', 'editingVersionChecklistItemBody');
    }

    public function moveVersionChecklistItem(string $itemId, int $direction)
    {
        $version = $this->editingVersionId ? Card::withoutGlobalScope('active')->find($this->editingVersionId) : null;
        abort_unless($version && $version->boardId() === $this->board->id, 403);
        Gate::authorize('manageChecklist', $version);

        $index = $this->versionChecklistIndex($itemId);

        if ($index === null) {
            return;
        }

        $target = $index + $direction;

        if ($target < 0 || $target >= count($this->versionChecklist)) {
            return;
        }

        $items = $this->versionChecklist;
        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
        $this->versionChecklist = $items;

        $this->persistVersionChanges();
    }

    /**
     * Os itens da checklist da versao podem ser recem-criados (uuid) ou virem
     * do banco (id inteiro), entao a comparacao e feita como texto.
     */
    private function versionChecklistIndex(string $itemId): ?int
    {
        foreach ($this->versionChecklist as $index => $item) {
            if ((string) $item['id'] === $itemId) {
                return $index;
            }
        }

        return null;
    }

    /**
     * A checklist da versao faz parte do formulario: so o botao de salvar
     * grava. Por isso o save precisa aplicar no banco as edicoes, a ordem e
     * as remocoes feitas dentro do modal.
     */
    private function syncVersionChecklist(Card $version): void
    {
        $keptIds = [];
        $before = $version->checklistItems()->get()->keyBy('id');

        foreach ($this->versionChecklist as $index => $item) {
            $attributes = [
                'title' => $item['title'],
                'is_done' => $item['is_done'] ?? false,
                'position' => $index,
            ];

            if (is_numeric($item['id'])) {
                $id = (int) $item['id'];
                $old = $before->get($id);

                if ($old) {
                    if ($old->title !== $attributes['title']) {
                        CardActivity::record($version, 'checklist_changed', [
                            'change' => 'checklist_renamed',
                            'from' => $old->title,
                            'to' => $attributes['title'],
                        ]);
                    }
                    if ((bool) $old->is_done !== (bool) $attributes['is_done']) {
                        CardActivity::record($version, 'checklist_changed', [
                            'change' => $attributes['is_done'] ? 'checklist_completed' : 'checklist_reopened',
                            'name' => $attributes['title'],
                        ]);
                    }
                }

                $version->checklistItems()->whereKey($id)->update($attributes);
                $keptIds[] = $id;
            } else {
                $created = $version->checklistItems()->create($attributes);
                CardActivity::record($version, 'checklist_changed', [
                    'change' => 'checklist_added',
                    'name' => $attributes['title'],
                ]);
                /* O id novo volta para o estado local, senao o proximo autosave
                   criaria o mesmo item de novo. */
                $this->versionChecklist[$index]['id'] = $created->id;
                $keptIds[] = $created->id;
            }
        }

        foreach ($before as $item) {
            if (! in_array($item->id, $keptIds, true)) {
                CardActivity::record($version, 'checklist_changed', [
                    'change' => 'checklist_removed',
                    'name' => $item->title,
                ]);
            }
        }

        $version->checklistItems()->whereNotIn('id', $keptIds)->delete();
    }

    /**
     * Grava na hora o que mudou no modal de versao em edicao, como o autosave
     * do cartao. O modal de criacao nao grava nada: a versao ainda nao existe.
     */
    private function persistVersionChanges(): void
    {
        if ($this->editingVersionId === null) {
            return;
        }
        $version = Card::withoutGlobalScope('active')->find($this->editingVersionId);

        if (! $version) {
            return;
        }

        if ($version->archived_at !== null) {
            return;
        }

        $canFull = $this->canEditCardFully($version);
        $canLimited = $this->canEditCardLimited($version);
        $canTasks = $this->canEditVersionTasks($version);
        if (! $canLimited && ! $canTasks) {
            return;
        }

        $dueDate = $this->versionDate ?: null;
        $changes = [];

        if ($canFull) {
            $title = trim($this->versionTitle);
            if ($title !== '' && $title !== $version->title) {
                $changes['title'] = $title;
            }
            $description = $this->versionDescription ?: null;
            if ($version->description !== $description) {
                $changes['description'] = $description;
            }
            if ($version->due_date?->toDateString() !== $dueDate) {
                $changes['due_date'] = $dueDate;
            }
            if ($changes !== []) {
                if (array_key_exists('due_date', $changes)) {
                    CardActivity::record($version, 'date_changed', [
                        'field' => 'version_date',
                        'from' => $version->due_date?->toDateString(),
                        'to' => $changes['due_date'],
                    ]);
                }
                if (array_key_exists('description', $changes)) {
                    CardActivity::record($version, 'field_changed', [
                        'field' => 'description',
                        'from' => $version->description,
                        'to' => $changes['description'],
                    ]);
                }
                $version->update($changes);
            }
            $assignees = $this->normalizedIds($this->versionAssignees);
            $currentAssignees = $this->normalizedIds($version->assignees()->pluck('users.id')->all());
            $this->logPeopleChanges($version, 'developer', $currentAssignees, $assignees);
            if ($assignees !== $currentAssignees) {
                $version->assignees()->syncWithPivotValues($assignees, ['role' => 'developer']);
                $this->sendAssignmentNotifications($version, 'responsible', $currentAssignees, $assignees);
            }
        } else {
            if ($version->due_date?->toDateString() !== $dueDate) {
                CardActivity::record($version, 'date_changed', [
                    'field' => 'version_date',
                    'from' => $version->due_date?->toDateString(),
                    'to' => $dueDate,
                ]);
                $version->update(['due_date' => $dueDate]);
            }
        }

        $this->syncVersionChecklist($version);

        if ($this->versionTasksDirty && $canTasks) {
            $this->syncVersionTasks($version);
        }

        $this->refreshSingleCard($version);
        $this->broadcastBoardUpdated($version->id);
        $this->dispatch('version-autosaved');
    }

    /**
     * Vinculos antigos com tarefas reabertas: a regra atual desvincula ao
     * reabrir, entao eles sao limpos ao abrir a versao. Arquivadas ficam.
     */
    private function pruneReopenedVersionTasks(Card $version): void
    {
        $orphans = $version->versionTasks()
            ->withoutGlobalScope('active')
            ->whereNull('archived_at')
            ->where('is_done', false)
            ->pluck('cards.id');

        if ($orphans->isNotEmpty()) {
            $version->versionTasks()->detach($orphans->all());
        }
    }

    private function syncVersionTasks(Card $version): void
    {
        $ids = array_values(array_diff(
            $this->normalizedIds($this->versionTaskIds),
            $this->tasksInOtherVersions()
        ));
        $current = $this->normalizedIds($version->versionTasks()->withoutGlobalScope('active')->pluck('cards.id')->all());

        if ($ids !== $current) {
            $version->versionTasks()->sync($ids);
        }
    }

    /**
     * Tarefas que ja pertencem a outra versao. A versao em edicao nao conta,
     * senao ela perderia as proprias tarefas ao ser salva de novo.
     *
     * @return array<int, int>
     */
    private function tasksInOtherVersions(): array
    {
        return DB::table('card_version_tasks')
            ->when(
                $this->editingVersionId !== null,
                fn ($query) => $query->where('version_card_id', '!=', $this->editingVersionId)
            )
            ->pluck('task_card_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** Ids comparaveis: inteiros, sem repeticao e em ordem. */
    private function normalizedIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    /**
     * A selecao de tarefas do modal em edicao chega pelo Alpine a cada clique;
     * aqui ela entra na propriedade e o autosave grava.
     */
    public function saveVersionTasks(array $ids = []): void
    {
        $version = $this->editingVersionId ? Card::withoutGlobalScope('active')->find($this->editingVersionId) : null;
        if (! $version || ! $this->canEditVersionTasks($version)) {
            return;
        }

        $this->versionTaskIds = $this->normalizedIds($ids);
        $this->versionTasksDirty = true;

        $this->assertVersionTasks($this->versionTaskIds);
        $this->persistVersionChanges();
    }

    private function versionTargetColumn(): Column
    {
        return Column::where('board_id', $this->board->id)->findOrFail($this->moveTargetColumnId);
    }

    public function moveVersion(int $versionId)
    {
        $version = Card::withoutGlobalScope('active')->findOrFail($versionId);
        abort_unless($version->is_version && $version->boardId() === $this->board->id, 403);
        abort_if($version->archived_at !== null, 403);
        Gate::authorize('move', $version);

        $target = $this->versionTargetColumn();

        if ($target->id === $version->column_id) {
            return;
        }

        $fromColumn = $version->columnIgnoringArchive();
        $sourceColumnId = $version->column_id;

        $version->update([
            'column_id' => $target->id,
            'position' => $this->nextPositionIn($target),
        ]);

        Card::withoutGlobalScope('active')->where('column_id', $sourceColumnId)
            ->orderBy('position')
            ->get()
            ->each(fn (Card $item, int $index) => $item->update(['position' => $index]));

        CardActivity::record($version, 'moved', [
            'from_column' => $fromColumn?->name,
            'to_column' => $target->name,
        ]);

        $this->versionColumnId = $target->id;
        $this->moveTargetColumnId = null;
        $this->showMovePanel = false;

        $this->refreshBoardCards();
        $this->syncUrl();
        $this->broadcastBoardUpdated($version->id);

        $this->dispatch('toast', type: 'success', message: __('app.board.version_moved'));
    }

    public function copyVersion(int $versionId)
    {
        $version = Card::withoutGlobalScope('active')->findOrFail($versionId);
        abort_unless($version->is_version && $version->boardId() === $this->board->id, 403);
        Gate::authorize('delete', $version); // base: membros não copiam; concedível via permissão de excluir

        $target = $this->versionTargetColumn();

        $copy = DB::transaction(function () use ($version, $target) {
            $copy = $target->cards()->create([
                'title' => $version->title,
                'description' => $version->description,
                'start_date' => $version->start_date,
                'due_date' => $version->due_date,
                'is_version' => true,
                'position' => $this->nextPositionIn($target),
            ]);

            $copy->assignees()->syncWithPivotValues(
                $version->assignees()->pluck('users.id')->all(),
                ['role' => 'developer']
            );

            // As tarefas ficam com a versao original: cada tarefa pertence a
            // uma unica versao.

            foreach ($version->checklistItems()->orderBy('position')->get() as $item) {
                $copy->checklistItems()->create([
                    'title' => $item->title,
                    'is_done' => $item->is_done,
                    'position' => $item->position,
                ]);
            }

            return $copy;
        });

        $this->moveTargetColumnId = null;
        $this->showMovePanel = false;

        $this->refreshBoardCards();
        $this->syncUrl();
        $this->broadcastBoardUpdated($copy->id);

        $this->dispatch('toast', type: 'success', message: __('app.board.version_copied'));
    }

    public function removeVersionAssignee(int $userId)
    {
        $version = $this->editingVersionId ? Card::withoutGlobalScope('active')->find($this->editingVersionId) : null;
        if ($version ? ! $this->canEditCardFully($version) : ! $this->board->isAdmin(Auth::user())) {
            return;
        }

        $this->versionAssignees = array_values(array_diff($this->versionAssignees, [$userId]));

        $this->persistVersionChanges();
    }

    /**
     * O board e re-hidratado do banco a cada request do Livewire, sem nenhuma
     * das relacoes carregadas no mount(). Sem repovoar aqui, a view busca
     * assignees, testers, tags, system, priority, type e checklist
     * preguiçosamente: uma query por cartao do quadro, em toda acao que nao
     * chame refreshBoardCards() por conta propria.
     */
    private function restoreBoardCards(): void
    {
        // Basta checar 'cards': quando ela vem carregada, as aninhadas
        // (assignees, tags, checklist...) vem junto, porque mount() e
        // refreshBoardCards() pedem as duas na mesma chamada. O === false
        // evita recarregar quando o quadro nao tem colunas nenhuma.
        if ($this->board->columns->first()?->relationLoaded('cards') === false) {
            $this->refreshBoardCards();
        }
    }

    public function createCard()
    {
        $validated = $this->validate([
            'creatingColumnId' => ['required', 'integer'],
            'cardTitle' => ['required', 'string', 'max:255'],
            'cardDescription' => ['nullable', 'string', 'max:10000'],
            'cardBranch' => ['nullable', 'string', 'max:255'],
            'cardDueDate' => ['nullable', 'date'],
            'cardStartDate' => ['nullable', 'date'],
            'cardAssignees' => ['array'],
            'cardAssignees.*' => ['integer', 'exists:users,id'],
            'cardTesters' => ['array'],
            'cardTesters.*' => ['integer', 'exists:users,id'],
            'cardTagIds' => ['array'],
            'cardTagIds.*' => ['integer', Rule::exists('tags', 'id')->where('board_id', $this->board->id)],
            'cardSystemId' => ['nullable', 'integer', Rule::exists('systems', 'id')->where('board_id', $this->board->id)],
            'cardPriorityId' => ['nullable', 'integer', Rule::exists('priorities', 'id')->where('board_id', $this->board->id)],
            'cardTypeId' => ['nullable', 'integer', Rule::exists('types', 'id')->where('board_id', $this->board->id)],
        ]);

        $column = Column::findOrFail($validated['creatingColumnId']);

        abort_unless($column->board_id === $this->board->id, 403);

        Gate::authorize('create', [Card::class, $column]);

        $this->assertMembers(array_merge($validated['cardAssignees'], $validated['cardTesters']));

        $card = DB::transaction(function () use ($column, $validated) {
            $lastPosition = $column->cards()->max('position') ?? -1;

            $card = $column->cards()->create([
                'title' => $validated['cardTitle'],
                'description' => $validated['cardDescription'],
                'branch' => $validated['cardBranch'] ?: null,
                'due_date' => $validated['cardDueDate'],
                'start_date' => $validated['cardStartDate'],
                'system_id' => $validated['cardSystemId'],
                'priority_id' => $validated['cardPriorityId'],
                'type_id' => $validated['cardTypeId'],
                'position' => $lastPosition + 1,
            ]);

            $card->tags()->sync($validated['cardTagIds']);

            $card->assignees()->syncWithPivotValues($validated['cardAssignees'], ['role' => 'developer']);
            $card->testers()->syncWithPivotValues($validated['cardTesters'], ['role' => 'tester']);

            foreach ($this->pendingChecklist as $index => $item) {
                $card->checklistItems()->create([
                    'title' => $item['title'],
                    'is_done' => $item['is_done'] ?? false,
                    'position' => $index,
                ]);
            }

            foreach ($this->pendingAttachments as $attachment) {
                $card->attachments()->create([
                    'user_id' => Auth::id(),
                    'original_name' => $attachment['original_name'],
                    'stored_name' => $attachment['stored_name'],
                    'mime_type' => $attachment['mime_type'],
                    'size' => $attachment['size'],
                ]);
            }

            return $card;
        });

        if ($validated['cardStartDate']) {
            CardActivity::record($card, 'date_changed', ['field' => 'start_date', 'from' => null, 'to' => $validated['cardStartDate']]);
        }
        if ($validated['cardDueDate']) {
            CardActivity::record($card, 'date_changed', ['field' => 'due_date', 'from' => null, 'to' => $validated['cardDueDate']]);
        }

        $this->sendAssignmentNotifications($card, 'developer', [], $validated['cardAssignees']);
        $this->sendAssignmentNotifications($card, 'tester', [], $validated['cardTesters']);

        $this->notifyMentionedInDescription($card, null, $validated['cardDescription']);

        $this->reset('creatingColumnId', 'cardTitle', 'cardDescription', 'cardBranch', 'cardDueDate', 'cardStartDate', 'cardAssignees', 'cardTesters', 'cardTagIds', 'cardSystemId', 'cardPriorityId', 'cardTypeId', 'cardComments', 'newComment', 'cardChecklist', 'newChecklistItem', 'cardAttachments', 'newCardAttachment', 'pendingChecklist', 'pendingAttachments', 'editingCommentId', 'editingCommentBody', 'replyingToCommentId', 'replyComment', 'editingChecklistItemId', 'editingChecklistItemBody');

        $this->board->refresh()->load([
            'columns.cards' => fn ($query) => $query->whereNull('archived_at')->withCount(['comments', 'attachments']),
            'columns.cards.assignees:id,name,email,avatar_path',
            'columns.cards.testers:id,name,email,avatar_path',
            'columns.cards.tags',
            'columns.cards.system',
            'columns.cards.priority',
            'columns.cards.type',
            'columns.cards.checklistItems',
        ]);

        $this->syncUrl();

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.card_created'));
    }

    public function closeCardModal()
    {
        $this->reset('creatingColumnId', 'editingCardId', 'cardTitle', 'cardDescription', 'cardBranch', 'cardDueDate', 'cardStartDate', 'cardAssignees', 'cardTesters', 'cardTagIds', 'cardSystemId', 'cardPriorityId', 'cardTypeId', 'cardComments', 'newComment', 'cardChecklist', 'newChecklistItem', 'cardAttachments', 'newCardAttachment', 'pendingChecklist', 'pendingAttachments', 'editingCommentId', 'editingCommentBody', 'replyingToCommentId', 'replyComment', 'editingChecklistItemId', 'editingChecklistItemBody', 'showMovePanel', 'moveTargetBoardId', 'moveTargetColumnId', 'showCardLogModal', 'cardLogCardId', 'cardLogEntries');

        $this->dispatch('card-modal-closed');
        $this->syncUrl();
    }

    public function addComment()
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($this->editingCardId);

        $board = $card->columnIgnoringArchive()?->board ?? $this->board;
        abort_unless($board->isMember(Auth::user()), 403);

        Gate::authorize('comment', $card);

        abort_if($card->isLocked(), 403);

        $validated = $this->validate([
            'newComment' => ['required', 'string', 'min:1', 'max:10000'],
        ]);

        $comment = $card->comments()->create([
            'user_id' => Auth::id(),
            'body' => trim(strip_tags($validated['newComment'])),
        ]);

        $this->notifyMentionedInComment($card, $comment);

        $this->refreshCardComments($card);
        $this->refreshBoardCards();
        $this->broadcastBoardUpdated($card->id);
        $this->reset('newComment');
        $this->dispatch('comment-added', reply: false);
    }

    public function startReply(int $commentId)
    {
        $comment = CardComment::findOrFail($commentId);

        $board = $comment->card?->columnIgnoringArchive()?->board ?? $this->board;
        abort_unless($board->isMember(Auth::user()), 403);

        Gate::authorize('comment', $comment->card);

        $this->cancelEditComment();
        $this->replyingToCommentId = $comment->id;
        $this->replyComment = '';
    }

    public function cancelReply()
    {
        $this->reset('replyingToCommentId', 'replyComment');
    }

    public function toggleCommentsOrder(): void
    {
        $this->commentsOldestFirst = ! $this->commentsOldestFirst;

        $card = Card::withoutGlobalScope('active')->find($this->editingCardId);
        if ($card && $card->boardId() === $this->board->id) {
            $this->refreshCardComments($card);
        }
    }

    public function addReply()
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($this->editingCardId);

        $board = $card->columnIgnoringArchive()?->board ?? $this->board;
        abort_unless($board->isMember(Auth::user()), 403);

        Gate::authorize('comment', $card);

        abort_if($card->isLocked(), 403);

        $parent = CardComment::findOrFail($this->replyingToCommentId);

        abort_unless((int) $parent->card_id === (int) $card->id, 403);

        // Um nivel so: nao se responde uma resposta.
        abort_if($parent->parent_id !== null, 403);

        $validated = $this->validate([
            'replyComment' => ['required', 'string', 'min:1', 'max:10000'],
        ]);

        $comment = $card->comments()->create([
            'user_id' => Auth::id(),
            'parent_id' => $parent->id,
            'body' => trim(strip_tags($validated['replyComment'])),
        ]);

        $this->notifyMentionedInComment($card, $comment);

        $this->cancelReply();
        $this->refreshCardComments($card);
        $this->refreshBoardCards();
        $this->broadcastBoardUpdated($card->id);
        $this->dispatch('comment-added', reply: true);
    }

    public function deleteComment(int $commentId)
    {
        $comment = CardComment::findOrFail($commentId);

        Gate::authorize('deleteComment', $comment);

        $comment->delete();

        $this->refreshCardComments(Card::withoutGlobalScope('active')->findOrFail($this->editingCardId ?? $comment->card_id));
        $this->refreshBoardCards();
        $this->broadcastBoardUpdated($comment->card_id);
    }

    public function startEditComment(int $commentId)
    {
        $comment = CardComment::findOrFail($commentId);

        Gate::authorize('updateComment', $comment);

        $this->editingCommentId = $comment->id;
        $this->editingCommentBody = $comment->body;
    }

    public function cancelEditComment()
    {
        $this->reset('editingCommentId', 'editingCommentBody', 'replyingToCommentId', 'replyComment', 'editingChecklistItemId', 'editingChecklistItemBody');
    }

    public function updateComment(int $commentId)
    {
        $comment = CardComment::findOrFail($commentId);

        Gate::authorize('updateComment', $comment);

        $validated = $this->validate([
            'editingCommentBody' => ['required', 'string', 'min:1', 'max:10000'],
        ]);

        $comment->update([
            'body' => trim(strip_tags($validated['editingCommentBody'])),
        ]);

        $card = Card::withoutGlobalScope('active')->findOrFail($this->editingCardId ?? $comment->card_id);
        $this->notifyMentionedInComment($card, $comment);

        $this->cancelEditComment();

        $this->refreshCardComments($card);

        $this->broadcastBoardUpdated($comment->card_id);

        $this->dispatch('toast', type: 'success', message: __('app.board.comment_updated'));
    }

    public function uploadAttachment()
    {
        if ($this->creatingColumnId !== null) {
            $column = Column::findOrFail($this->creatingColumnId);
            Gate::authorize('create', [Card::class, $column]);

            $this->validate(
                ['newCardAttachment' => ['required', 'file', 'max:51200', 'mimes:'.self::ATTACHMENT_MIMES]],
                ['newCardAttachment.max' => __('app.board.attachment_too_large')],
            );

            $file = $this->newCardAttachment;
            $storedName = $file->hashName();
            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getMimeType();
            $size = $file->getSize();

            $file->storeAs('card-attachments', $storedName, 'local');

            $this->pendingAttachments[] = [
                'id' => Str::uuid()->toString(),
                'original_name' => $originalName,
                'stored_name' => $storedName,
                'mime_type' => $mimeType,
                'size' => $size,
                'is_image' => str_starts_with($mimeType, 'image/'),
                'url' => URL::temporarySignedRoute('attachments.pending', now()->addHour(), ['name' => $storedName]),
                'size_label' => $size >= 1048576
                    ? number_format($size / 1048576, 2).' MB'
                    : ($size >= 1024 ? number_format($size / 1024, 0).' KB' : $size.' B'),
                'user_name' => Auth::user()?->name ?? __('app.board.unknown_user'),
                'created_at' => now()->diffForHumans(),
                'can_delete' => true,
            ];

            $this->reset('newCardAttachment');

            $this->dispatch('toast', type: 'success', message: __('app.board.attachment_added'));

            return;
        }

        $card = Card::withoutGlobalScope('active')->findOrFail($this->editingCardId);

        $board = $card->columnIgnoringArchive()?->board ?? $this->board;
        abort_unless($board->isMember(Auth::user()), 403);

        Gate::authorize('attach', $card);

        $this->validate(
            ['newCardAttachment' => ['required', 'file', 'max:51200', 'mimes:'.self::ATTACHMENT_MIMES]],
            ['newCardAttachment.max' => __('app.board.attachment_too_large')],
        );

        $file = $this->newCardAttachment;
        $storedName = $file->hashName();
        $originalName = $file->getClientOriginalName();

        $file->storeAs('card-attachments', $storedName, 'local');

        $attachment = $card->attachments()->create([
            'user_id' => Auth::id(),
            'original_name' => $originalName,
            'stored_name' => $storedName,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        $this->notifyAttachmentAdded($card, $attachment);
        CardActivity::record($card, 'attachment_added', ['name' => $attachment->original_name]);

        $this->refreshCardAttachments($card);
        $this->refreshBoardCards();
        $this->reset('newCardAttachment');
        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.attachment_added'));
    }

    public function deleteAttachment(int $attachmentId)
    {
        $attachment = CardAttachment::findOrFail($attachmentId);

        Gate::authorize('deleteAttachment', $attachment);

        $card = Card::withoutGlobalScope('active')->find($attachment->card_id);
        $name = $attachment->original_name;

        Storage::disk($attachment->disk())->delete($attachment->path());

        $attachment->delete();

        if ($card) {
            CardActivity::record($card, 'attachment_removed', ['name' => $name]);
        }

        $this->refreshCardAttachments(Card::withoutGlobalScope('active')->findOrFail($this->editingCardId ?? $attachment->card_id));
        $this->refreshBoardCards();
        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.attachment_deleted'));
    }

    public function addPendingChecklistItem()
    {
        $this->validate([
            'newChecklistItem' => ['required', 'string', 'max:255'],
        ]);

        $this->pendingChecklist[] = [
            'id' => Str::uuid()->toString(),
            'title' => trim($this->newChecklistItem),
            'is_done' => false,
        ];

        $this->reset('newChecklistItem');
    }

    public function togglePendingChecklistItem(string $itemId)
    {
        foreach ($this->pendingChecklist as $index => $item) {
            if ($item['id'] === $itemId) {
                $item['is_done'] = ! $item['is_done'];
                $this->pendingChecklist[$index] = $item;

                return;
            }
        }
    }

    public function removePendingChecklistItem(string $itemId)
    {
        $this->pendingChecklist = collect($this->pendingChecklist)
            ->reject(fn (array $item) => $item['id'] === $itemId)
            ->values()
            ->all();
    }

    public function removePendingAttachment(string $itemId)
    {
        foreach ($this->pendingAttachments as $index => $attachment) {
            if ($attachment['id'] === $itemId) {
                Storage::disk('local')->delete('card-attachments/'.$attachment['stored_name']);
                unset($this->pendingAttachments[$index]);
                $this->pendingAttachments = collect($this->pendingAttachments)->values()->all();

                return;
            }
        }
    }

    private function discardPendingAttachments(): void
    {
        foreach ($this->pendingAttachments as $attachment) {
            Storage::disk('local')->delete('card-attachments/'.$attachment['stored_name']);
        }

        $this->pendingChecklist = [];
        $this->pendingAttachments = [];
    }

    public function reactToComment(int $commentId, string $emoji)
    {
        $comment = CardComment::findOrFail($commentId);

        $board = $comment->card?->columnIgnoringArchive()?->board ?? $this->board;
        abort_unless($board->isMember(Auth::user()), 403);

        Gate::authorize('react', $comment);

        abort_unless(in_array($emoji, $this->reactionOptions, true), 422);

        $userId = Auth::id();

        $current = $comment->reactions()
            ->where('user_id', $userId)
            ->first();

        $added = false;

        if ($current && $current->emoji === $emoji) {
            $current->delete();
        } else {
            $comment->reactions()
                ->where('user_id', $userId)
                ->whereKeyNot($current?->id)
                ->delete();

            if ($current) {
                $current->update(['emoji' => $emoji]);
            } else {
                $comment->reactions()->create([
                    'user_id' => $userId,
                    'emoji' => $emoji,
                ]);
            }

            $added = true;
        }

        $this->refreshCardComments($comment->card);

        $this->broadcastBoardUpdated($comment->card_id);

        if ($added && (int) $comment->user_id !== (int) $userId && $comment->author) {
            $comment->author->notify(new ReactionReceived(
                Auth::user(),
                $comment->card->board,
                $comment->card,
                $comment,
                $emoji,
            ));

            event(new NotificationReceived($comment->user_id));
        }
    }

    public function getReactionOptionsProperty(): array
    {
        return ['👍', '❤️', '😄', '🎉', '🚀', '👀', '✅', '❗', '👎', '🔥', '❌', '⚠️', '😂', '😅', '🤔', '😮', '😢', '😍', '😡', '💯', '👏', '🤝', '💪', '🙌', '👌', '🤣', '😁', '😎', '🤩', '🥳', '😭', '😱', '🤯', '🫡', '🙄', '😴', '🎊', '✨', '💡', '🚫', '🤷', '😇', '🤞', '👋', '🫶', '💜', '⭐'];
    }

    public function getEmojiOptionsProperty(): array
    {
        return Lang::get('app.tags.emoji_options');
    }

    private function refreshCardComments(Card $card)
    {
        // A lista traz so os comentarios raiz; as respostas vem aninhadas.
        $direction = $this->commentsOldestFirst ? 'asc' : 'desc';

        $this->cardComments = $card->comments()
            ->whereNull('parent_id')
            ->with(['user:id,name,email,avatar_path', 'replies.user:id,name,email,avatar_path', 'replies.reactions.user:id,name'])
            ->orderBy('created_at', $direction)
            ->orderBy('id', $direction)
            ->get()
            ->map(function (CardComment $c) {
                $data = $this->commentPayload($c);
                $data['replies'] = $c->replies->map(fn (CardComment $r) => $this->commentPayload($r))->all();

                return $data;
            })
            ->values()->toArray();
    }

    /**
     * Formato de um comentario (raiz ou resposta) para a view.
     */
    private function commentPayload(CardComment $comment): array
    {
        return [
            'id' => $comment->id,
            'user_id' => $comment->user_id,
            'body' => $comment->body,
            'author_name' => $comment->user->name ?? __('app.board.unknown_user'),
            'author_avatar' => $comment->user?->avatarUrl() ?? '',
            'created_at' => $comment->created_at->format('d/m/Y H:i'),
            'created_at_relative' => $comment->created_at->diffForHumans(),
            'edited_at' => $comment->updated_at && $comment->updated_at->gt($comment->created_at)
                ? $comment->updated_at->format('d/m/Y H:i')
                : null,
            'can_edit' => Gate::allows('updateComment', $comment),
            'can_delete' => Gate::allows('deleteComment', $comment),
            'reactions' => $comment->reactions
                ->groupBy('emoji')
                ->map(fn ($group) => [
                    'emoji' => $group->first()->emoji,
                    'count' => $group->count(),
                    'reacted' => $group->contains('user_id', Auth::id()),
                    'names' => $group
                        ->map(fn ($reaction) => $reaction->user->name ?? __('app.board.unknown_user'))
                        ->values()
                        ->all(),
                ])
                ->values()
                ->toArray(),
        ];
    }

    private function refreshChecklist(Card $card)
    {
        $this->cardChecklist = $card->checklistItems()->get()->map(
            fn (CardChecklistItem $item) => [
                'id' => $item->id,
                'title' => $item->title,
                'is_done' => $item->is_done,
            ]
        )->values()->toArray();
    }

    private function refreshCardAttachments(Card $card)
    {
        $this->cardAttachments = $card->attachments()->get()->map(
            fn (CardAttachment $attachment) => [
                'id' => $attachment->id,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'is_image' => $attachment->isImage(),
                'url' => $attachment->url(),
                'size_label' => $attachment->sizeLabel(),
                'user_name' => $attachment->user->name ?? __('app.board.unknown_user'),
                'created_at' => $attachment->created_at->diffForHumans(),
                'can_delete' => Gate::allows('deleteAttachment', $attachment),
            ]
        )->values()->toArray();
    }

    private function lightboxItems(array $attachments): array
    {
        return array_values(array_filter(array_map(function ($a) {
            $kind = $a['is_image']
                ? 'image'
                : (str_starts_with($a['mime_type'] ?? '', 'video/')
                    ? 'video'
                    : (($a['mime_type'] ?? '') === 'application/pdf' ? 'pdf' : null));

            return $kind === null ? null : [
                'url' => $a['url'],
                'download' => is_int($a['id'])
                    ? route('attachments.download', $a['id'])
                    : $a['url'],
                'name' => $a['original_name'],
                'kind' => $kind,
                'size' => $a['size_label'] ?? '',
                'uploaded' => $a['created_at'] ?? '',
                'user' => $a['user_name'] ?? '',
            ];
        }, $attachments)));
    }

    private function lightboxJson(array $items): string
    {
        return json_encode($items, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function addChecklistItem()
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($this->editingCardId);

        $board = $card->columnIgnoringArchive()?->board ?? $this->board;
        abort_unless($board->isMember(Auth::user()), 403);

        Gate::authorize('manageChecklist', $card);

        $validated = $this->validate([
            'newChecklistItem' => ['required', 'string', 'max:255'],
        ]);

        $title = trim($validated['newChecklistItem']);
        $card->checklistItems()->create([
            'title' => $title,
            'position' => ($card->checklistItems()->max('position') ?? -1) + 1,
        ]);
        CardActivity::record($card, 'checklist_changed', ['change' => 'checklist_added', 'name' => $title]);

        $this->reset('newChecklistItem');
        $this->refreshChecklistAndBoard($card);
    }

    public function toggleChecklistItem(int $itemId)
    {
        $item = CardChecklistItem::findOrFail($itemId);

        $card = $item->card;

        $board = $card->columnIgnoringArchive()?->board ?? $this->board;
        abort_unless($board->isMember(Auth::user()), 403);

        Gate::authorize('toggleChecklist', $card);

        $change = $item->is_done ? 'checklist_reopened' : 'checklist_completed';
        $item->update(['is_done' => ! $item->is_done]);
        CardActivity::record($card, 'checklist_changed', ['change' => $change, 'name' => $item->title]);

        $this->refreshChecklistAndBoard($card);
    }

    public function deleteChecklistItem(int $itemId)
    {
        $item = CardChecklistItem::findOrFail($itemId);

        $card = $item->card;

        Gate::authorize('manageChecklist', $card);

        $title = $item->title;
        $item->delete();
        CardActivity::record($card, 'checklist_changed', ['change' => 'checklist_removed', 'name' => $title]);

        $this->refreshChecklistAndBoard($card);
    }

    public function startEditChecklistItem(int $itemId)
    {
        $item = CardChecklistItem::findOrFail($itemId);

        Gate::authorize('manageChecklist', $item->card);

        $board = $item->card?->columnIgnoringArchive()?->board ?? $this->board;
        abort_unless($board->isMember(Auth::user()), 403);

        $this->editingChecklistItemId = $item->id;
        $this->editingChecklistItemBody = $item->title;
    }

    public function updateChecklistItem()
    {
        if ($this->editingChecklistItemId === null) {
            return;
        }

        $item = CardChecklistItem::findOrFail($this->editingChecklistItemId);

        Gate::authorize('manageChecklist', $item->card);

        $validated = $this->validate([
            'editingChecklistItemBody' => ['required', 'string', 'max:255'],
        ]);

        $oldTitle = $item->title;
        $title = trim($validated['editingChecklistItemBody']);
        $item->update(['title' => $title]);

        if ($oldTitle !== $title) {
            CardActivity::record($item->card, 'checklist_changed', [
                'change' => 'checklist_renamed',
                'from' => $oldTitle,
                'to' => $title,
            ]);
        }

        $this->reset('editingChecklistItemId', 'editingChecklistItemBody');
        $this->refreshChecklistAndBoard($item->card);
    }

    public function cancelEditChecklistItem()
    {
        $this->reset('editingChecklistItemId', 'editingChecklistItemBody');
    }

    public function moveChecklistItem(int $itemId, int $direction)
    {
        $item = CardChecklistItem::findOrFail($itemId);

        Gate::authorize('manageChecklist', $item->card);

        $ordered = $item->card->checklistItems()
            ->orderBy('position')
            ->get()
            ->values();

        $index = $ordered->search(fn (CardChecklistItem $entry) => $entry->id === $item->id);
        $targetIndex = $index + $direction;

        if ($index === false || $targetIndex < 0 || $targetIndex >= $ordered->count()) {
            return;
        }

        $target = $ordered[$targetIndex];

        DB::transaction(function () use ($item, $target) {
            $tmp = $item->position;
            $item->update(['position' => $target->position]);
            $target->update(['position' => $tmp]);
        });

        $this->refreshChecklistAndBoard($item->card);
    }

    private function refreshChecklistAndBoard(Card $card): void
    {
        $this->refreshChecklist($card);

        $this->refreshBoardCards();

        $this->broadcastBoardUpdated($card->id);

        // O pill de "Salvo" so aparecia com o autosave dos campos do cartao:
        // a checklist gravava no banco sem avisar que tinha gravado.
        $this->dispatch('card-autosaved');
    }

    /** O componente usa o render automatico do Livewire; sem este hook os
     *  withCount dos cards voltam nulos depois de qualquer acao. */
    public function rendering(): void
    {
        $this->restoreBoardCounts();
    }

    private function restoreBoardCounts(): void
    {
        $cards = $this->board->columns
            ->flatMap->cards
            ->reject(fn (Card $card) => array_key_exists('comments_count', $card->getAttributes()));

        if ($cards->isEmpty()) {
            return;
        }

        $counts = Card::withoutGlobalScopes()
            ->withCount(['comments', 'attachments'])
            ->whereIn('id', $cards->map->id)
            ->get(['id', 'comments_count', 'attachments_count'])
            ->keyBy('id');

        foreach ($cards as $card) {
            $card->comments_count = $counts[$card->id]->comments_count;
            $card->attachments_count = $counts[$card->id]->attachments_count;
        }
    }

    private function refreshBoardAutomations(): void
    {
        $this->board->refresh()->load(['columns.automations.tag']);
    }

    private function refreshBoardCards(): void
    {
        // Tem que repetir exatamente as relacoes do mount(). Faltando uma, ela
        // volta a ser carregada preguiçosa durante a renderizacao — uma query
        // por cartao, que era o custo dominantemente percebido ao abrir e
        // fechar modal.
        $this->board->refresh()->load([
            'columns.cards' => fn ($query) => $query->whereNull('archived_at')->withCount(['comments', 'attachments']),
            'columns.cards.assignees:id,name,email,avatar_path',
            'columns.cards.testers:id,name,email,avatar_path',
            'columns.cards.tags',
            'columns.cards.system',
            'columns.cards.priority',
            'columns.cards.type',
            'columns.cards.checklistItems',
            'columns.cards.attachments.user:id,name',
            'columns.automations.tag',
        ]);
    }

    #[On('echo-private:boards.{board.id},BoardUpdated')]
    public function onBoardUpdated(array $payload): void
    {
        $this->refreshBoardCards();

        $this->closeFinishedEdits();

        // O wallpaper vive em document.body, fora do morph do Livewire: o
        // broadcast atualiza os cartoes, mas o fundo dos outros dispositivos
        // so acompanha se reaplicarmos.
        $this->applyWallpaperToBrowser();

        $cardId = $payload['cardId'] ?? null;

        if ($cardId !== null && $this->editingCardId === $cardId) {
            $card = Card::withoutGlobalScope('active')->find($cardId);

            if ($card) {
                $topCommentId = $this->cardComments[0]['id'] ?? null;

                $this->refreshCardComments($card);
                $this->refreshCardAttachments($card);
                $this->refreshChecklist($card);

                /* O relay do broadcast chega em paralelo com a acao que o
                   disparou e carrega o snapshot de antes dela. Sem repopular
                   as listas aqui, o modal volta a mostrar quem acabou de ser
                   removido. */
                $this->cardAssignees = $card->assignees()->pluck('users.id')->map(fn (int $id) => $id)->all();
                $this->cardTesters = $card->testers()->pluck('users.id')->map(fn (int $id) => $id)->all();
                $this->cardTagIds = $card->tags()->pluck('tags.id')->map(fn (int $id) => $id)->all();

                // Mesma relay com snapshot de antes da acao: sem isto o campo
                // de resposta reabre depois de enviar. So para as minhas acoes,
                // para nao fechar o rascunho de quem esta digitando.
                if (($payload['actorId'] ?? null) === Auth::id()) {
                    $this->cancelReply();
                }

                // Comentario novo de outra pessoa: id maior que o do topo
                // anterior (o meu ja rola via 'comment-added' em addComment).
                $newTopCommentId = $this->cardComments[0]['id'] ?? null;

                if ($newTopCommentId !== null && ($topCommentId === null || $newTopCommentId > $topCommentId)) {
                    $this->dispatch('comment-received');
                }
            }
        }
    }

    /**
     * O relay do broadcast chega com o snapshot de antes da acao que o
     * disparou. Se o usuario acabou de confirmar a edicao de um item da
     * checklist ou de um comentario, esse snapshot ainda diz que ele esta em
     * edicao e o input volta a aparecer vazio. A edicao so continua aberta
     * quando o texto que o cliente mandou e diferente do que ja esta no banco
     * — ou seja, quando o usuario ainda esta digitando.
     */
    private function closeFinishedEdits(): void
    {
        if ($this->editingChecklistItemId !== null) {
            $item = CardChecklistItem::find($this->editingChecklistItemId);

            if (! $item || $item->title === trim((string) $this->editingChecklistItemBody)) {
                $this->reset('editingChecklistItemId', 'editingChecklistItemBody');
            }
        }

        if ($this->editingCommentId !== null) {
            $comment = CardComment::find($this->editingCommentId);

            if (! $comment || $comment->body === trim(strip_tags((string) $this->editingCommentBody))) {
                $this->reset('editingCommentId', 'editingCommentBody', 'replyingToCommentId', 'replyComment');
            }
        }
    }

    private function broadcastBoardUpdated(?int $cardId = null, ?int $boardId = null): void
    {
        BoardUpdated::dispatch($boardId ?? $this->board->id, Auth::id(), $cardId);
    }

    public function openEditCard(int $cardId)
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($cardId);
        abort_unless($card->boardId() === $this->board->id, 403);
        Gate::authorize('view', $card);

        // Versao abre no modal enxuto, nunca no modal de tarefa.
        if ($card->is_version) {
            $this->openEditVersion($card->id);

            return;
        }

        $this->fillEditCard($card);
    }

    private function fillEditCard(Card $card)
    {
        $this->editingCardId = $card->id;
        $this->cardTitle = $card->title;
        $this->cardDescription = $card->description ?? '';
        $this->cardBranch = $card->branch ?? '';
        $this->cardDueDate = $card->due_date?->toDateString();
        $this->cardStartDate = $card->start_date?->toDateString();
        $this->dispatch('card-modal-open');
        $this->refreshCardComments($card);
        $this->refreshCardAttachments($card);
        $this->newComment = '';
        $this->cardAssignees = $card->assignees()->pluck('users.id')->map(fn (int $id) => $id)->all();
        $this->cardTesters = $card->testers()->pluck('users.id')->map(fn (int $id) => $id)->all();
        $this->cardTagIds = $card->tags()->pluck('tags.id')->map(fn (int $id) => $id)->all();
        $this->cardSystemId = $card->system_id;
        $this->cardPriorityId = $card->priority_id;
        $this->cardTypeId = $card->type_id;

        $this->refreshChecklist($card);

        $this->syncUrl($card);
    }

    /**
     * Apenas cartoes concluidos e nao arquivados do proprio quadro podem
     * compor uma versao. Arquivado sai da conta: ele nem aparece no board.
     *
     * @param  array<int, int>  $cardIds
     */
    private function assertVersionTasks(array $cardIds): void
    {
        $cardIds = $this->normalizedIds($cardIds);

        if ($cardIds === []) {
            return;
        }

        // Tarefas ja vinculadas nao sao revalidadas: elas podem ter sido
        // reabertas/arquivadas depois de entrar na versao, e isso nao pode
        // impedir o admin de remover as demais.
        // O vinculo pode apontar para tarefa arquivada; o global scope a
        // esconderia e ela seria cobrada como "nova" na validacao abaixo.
        $current = $this->editingVersionId
            ? $this->normalizedIds(
                Card::withoutGlobalScope('active')->find($this->editingVersionId)?->versionTasks()->withoutGlobalScope('active')->pluck('cards.id')->all() ?? []
            )
            : [];

        $added = array_values(array_diff($cardIds, $current));

        if ($added === []) {
            return;
        }

        $count = Card::query()
            ->whereIn('id', $added)
            ->where('is_done', true)
            ->where('is_version', false)
            ->whereHas('column', fn ($query) => $query->where('board_id', $this->board->id))
            ->count();

        abort_unless($count === count($added), 403);
    }

    private function assertMembers(array $userIds)
    {
        foreach ($userIds as $userId) {
            abort_unless(
                $this->board->isMember(User::findOrFail($userId)),
                403,
                __('app.board.assignee_not_member')
            );
        }
    }

    private function syncUrl(?Card $card = null)
    {
        if (! $card && $this->editingVersionId) {
            $card = Card::withoutGlobalScope('active')->find($this->editingVersionId);
        }

        $this->dispatch('sync-url', url: $card
            ? route('boards.cards.show', [$this->board, $card])
            : route('boards.show', $this->board));
    }

    /**
     * Propriedades do formulario do cartao que o autosave acompanha. Tudo o
     * mais no modal ja grava sozinho, com o proprio botao.
     */
    private const CARD_FIELDS = [
        'cardTitle', 'cardDescription', 'cardBranch', 'cardStartDate', 'cardDueDate',
        'cardAssignees', 'cardTesters', 'cardTagIds', 'cardSystemId', 'cardPriorityId', 'cardTypeId',
    ];

    /* Campos do modal de versao que gravam sozinhos, como no modal do cartao. */
    private const VERSION_FIELDS = ['versionTitle', 'versionDescription', 'versionDate', 'versionAssignees'];

    public function updated(string $property): void
    {
        if (in_array($property, self::CARD_FIELDS, true)) {
            $this->persistCardChanges();
        }

        if (in_array($property, self::VERSION_FIELDS, true)) {
            $this->persistVersionChanges();
        }
    }

    /**
     * Reescreve o que mudou no cartao em edicao. Todos os campos passam por
     * aqui e a gravacao e guiada pelo diff contra o banco, entao comentario de
     * branch e notificacoes so saem quando o valor muda de verdade — o que
     * torna o metodo seguro para chamar em qualquer evento.
     */
    private function persistCardChanges(): void
    {
        if ($this->editingCardId === null || $this->creatingColumnId !== null) {
            return;
        }

        $card = Card::withoutGlobalScope('active')->find($this->editingCardId);

        if (! $card) {
            return;
        }

        if ($card->isLocked()) {
            return;
        }

        $board = $card->columnIgnoringArchive()?->board ?? $this->board;

        if (! $board) {
            return;
        }

        $canFull = $this->canEditCardFully($card);
        $canLimited = $this->canEditCardLimited($card);

        if (! $canLimited) {
            return;
        }

        $title = trim((string) $this->cardTitle);
        $branch = $this->cardBranch ? trim($this->cardBranch) : null;

        if ($canFull) {
            if ($title === '') {
                return;
            }
            $description = $this->cardDescription ?: null;

            $changes = [];

            foreach ([
                'title' => $title,
                'description' => $description,
                'branch' => $branch,
                'start_date' => $this->cardStartDate ?: null,
                'due_date' => $this->cardDueDate ?: null,
                'system_id' => $this->cardSystemId,
                'priority_id' => $this->cardPriorityId,
                'type_id' => $this->cardTypeId,
            ] as $column => $value) {
                if ($this->cardColumnValue($card, $column) !== $value) {
                    $changes[$column] = $value;
                }
            }
        } else {
            $changes = [];
            if ($this->cardColumnValue($card, 'branch') !== $branch) {
                $changes['branch'] = $branch;
            }
            if ($this->cardColumnValue($card, 'start_date') !== ($this->cardStartDate ?: null)) {
                $changes['start_date'] = $this->cardStartDate ?: null;
            }
            if ($this->cardColumnValue($card, 'due_date') !== ($this->cardDueDate ?: null)) {
                $changes['due_date'] = $this->cardDueDate ?: null;
            }
        }

        $oldBranch = $card->branch;
        $oldDescription = $card->description;

        if ($canFull) {
            $assignees = $this->sortedIds($this->cardAssignees);
            $testers = $this->sortedIds($this->cardTesters);
            $tagIds = $this->sortedIds($this->cardTagIds);

            $oldAssignees = $this->pivotIds($card, 'assignees');
            $oldTesters = $this->pivotIds($card, 'testers');
            $oldTagIds = $this->pivotIds($card, 'tags');

            $assigneesChanged = $oldAssignees !== $assignees;
            $testersChanged = $oldTesters !== $testers;
            $tagsChanged = $oldTagIds !== $tagIds;

            if ($changes === [] && ! $assigneesChanged && ! $testersChanged && ! $tagsChanged) {
                return;
            }

            $this->logPeopleChanges($card, 'developer', $oldAssignees, $assignees);
            $this->logPeopleChanges($card, 'tester', $oldTesters, $testers);
            $this->logTagChanges($card, $oldTagIds, $tagIds);

            if ($changes !== []) {
                foreach (array_intersect(array_keys($changes), ['start_date', 'due_date']) as $field) {
                    CardActivity::record($card, 'date_changed', [
                        'field' => $field,
                        'from' => $this->cardColumnValue($card, $field),
                        'to' => $changes[$field],
                    ]);
                }
                foreach (array_intersect(array_keys($changes), ['description', 'system_id', 'priority_id', 'type_id']) as $field) {
                    CardActivity::record($card, 'field_changed', match ($field) {
                        'description' => ['field' => 'description', 'from' => $card->description, 'to' => $changes['description']],
                        'system_id' => ['field' => 'system', 'from' => $card->system?->name, 'to' => $board->systems()->whereKey($changes['system_id'])->value('name')],
                        'priority_id' => ['field' => 'priority', 'from' => $card->priority?->name, 'to' => $board->priorities()->whereKey($changes['priority_id'])->value('name')],
                        'type_id' => ['field' => 'type', 'from' => $card->type?->name, 'to' => $board->types()->whereKey($changes['type_id'])->value('name')],
                    });
                }
                $card->update($changes);
            }

            if ($branch !== null && array_key_exists('branch', $changes)) {
                $card->comments()->create([
                    'user_id' => Auth::id(),
                    'body' => $oldBranch
                        ? __('app.board.branch_changed_comment', ['branch' => $branch])
                        : __('app.board.branch_set_comment', ['branch' => $branch]),
                ]);

                $this->refreshCardComments($card);
                $this->dispatch('comment-received');
            }

            if ($tagsChanged) {
                $card->tags()->sync($tagIds);
            }

            if ($assigneesChanged) {
                $card->assignees()->syncWithPivotValues($assignees, ['role' => 'developer']);
                $this->sendAssignmentNotifications($card, 'developer', $oldAssignees, $assignees);
            }

            if ($testersChanged) {
                $card->testers()->syncWithPivotValues($testers, ['role' => 'tester']);
                $this->sendAssignmentNotifications($card, 'tester', $oldTesters, $testers);
            }

            if (array_key_exists('description', $changes)) {
                $mentionedIds = $this->notifyMentionedInDescription($card, $oldDescription, $this->cardDescription);
                $this->notifyDescriptionChanged($card, $mentionedIds);
            }
        } else {
            if ($changes === []) {
                return;
            }

            foreach (array_intersect(array_keys($changes), ['start_date', 'due_date']) as $field) {
                CardActivity::record($card, 'date_changed', [
                    'field' => $field,
                    'from' => $this->cardColumnValue($card, $field),
                    'to' => $changes[$field],
                ]);
            }
            $card->update($changes);

            if ($branch !== null && array_key_exists('branch', $changes)) {
                $card->comments()->create([
                    'user_id' => Auth::id(),
                    'body' => $oldBranch
                        ? __('app.board.branch_changed_comment', ['branch' => $branch])
                        : __('app.board.branch_set_comment', ['branch' => $branch]),
                ]);

                $this->refreshCardComments($card);
                $this->dispatch('comment-received');
            }
        }

        $this->refreshSingleCard($card);
        $this->broadcastBoardUpdated($card->id);
        $this->dispatch('card-autosaved');
    }

    /* O picker devolve data como string Y-m-d e o model devolve Carbon, entao
       sem normalizar os dois lados nunca casariam e todo save gravaria. */
    private function cardColumnValue(Card $card, string $column): mixed
    {
        $value = $card->{$column};

        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;
    }

    private function sortedIds(?array $ids): array
    {
        $sorted = array_map('intval', $ids ?? []);

        sort($sorted);

        return $sorted;
    }

    private function pivotIds(Card $card, string $relation): array
    {
        $table = $relation === 'tags' ? 'tags.id' : 'users.id';
        $ids = $card->{$relation}()->pluck($table)->map(fn ($id) => (int) $id)->sort()->values()->all();

        return $ids;
    }

    /**
     * @param  array<int, int>  $old
     * @param  array<int, int>  $new
     */
    private function logPeopleChanges(Card $card, string $role, array $old, array $new): void
    {
        foreach (['added', 'removed'] as $change) {
            $ids = $change === 'added' ? array_diff($new, $old) : array_diff($old, $new);

            if ($ids !== []) {
                CardActivity::record($card, 'people_changed', [
                    'change' => $role . '_' . $change,
                    'names' => User::whereIn('id', $ids)->pluck('name')->implode(', '),
                ]);
            }
        }
    }

    /**
     * @param  array<int, int>  $old
     * @param  array<int, int>  $new
     */
    private function logTagChanges(Card $card, array $old, array $new): void
    {
        foreach (['added', 'removed'] as $change) {
            $ids = $change === 'added' ? array_diff($new, $old) : array_diff($old, $new);

            if ($ids !== []) {
                CardActivity::record($card, 'tag_changed', [
                    'change' => 'tag_' . $change,
                    'names' => Tag::whereIn('id', $ids)->pluck('name')->implode(', '),
                ]);
            }
        }
    }

    /**
     * Atualiza so o card editado no quadro ja carregado, em vez de recarregar
     * colunas e cards inteiros a cada gravacao.
     */
    private function refreshSingleCard(Card $card): void
    {
        $card->refresh()->load([
            'assignees:id,name,email,avatar_path',
            'testers:id,name,email,avatar_path',
            'tags',
            'system',
            'priority',
            'type',
            'checklistItems',
        ]);
        $card->loadCount(['comments', 'attachments']);

        foreach ($this->board->columns as $column) {
            $index = $column->cards->search(fn (Card $item) => $item->id === $card->id);

            if ($index !== false) {
                $column->cards->put($index, $card);

                break;
            }
        }
    }

    public function deleteCard(Card $card)
    {
        Gate::authorize('delete', $card);

        $card->delete();

        $this->reset('editingCardId', 'cardTitle', 'cardDescription', 'cardBranch', 'cardDueDate', 'cardStartDate', 'cardAssignees', 'cardTesters', 'cardTagIds', 'cardSystemId', 'cardPriorityId', 'cardTypeId', 'cardChecklist', 'newChecklistItem', 'cardAttachments', 'newCardAttachment', 'editingCommentId', 'editingCommentBody', 'replyingToCommentId', 'replyComment', 'editingChecklistItemId', 'editingChecklistItemBody');

        $this->board->refresh()->load([
            'columns.cards' => fn ($query) => $query->whereNull('archived_at')->withCount(['comments', 'attachments']),
            'columns.cards.assignees:id,name,email,avatar_path',
            'columns.cards.tags',
            'columns.cards.system',
            'columns.cards.priority',
            'columns.cards.type',
            'columns.cards.checklistItems',
        ]);

        $this->syncUrl();

        $this->broadcastBoardUpdated($card->id);

        $this->resetVersionForm();

        $this->dispatch('toast', type: 'success', message: __($card->is_version ? 'app.board.version_deleted' : 'app.board.card_deleted'));
    }

    public function archiveCard(int $cardId)
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($cardId);

        abort_unless($card->boardId() === $this->board->id, 403);

        Gate::authorize('archive', $card);

        $card->update(['archived_at' => now()]);
        CardActivity::record($card, 'archived');

        $this->reset('editingCardId', 'cardTitle', 'cardDescription', 'cardBranch', 'cardDueDate', 'cardStartDate', 'cardAssignees', 'cardTesters', 'cardTagIds', 'cardSystemId', 'cardPriorityId', 'cardTypeId', 'cardChecklist', 'newChecklistItem', 'cardAttachments', 'newCardAttachment', 'newComment', 'editingCommentId', 'editingCommentBody', 'replyingToCommentId', 'replyComment', 'editingChecklistItemId', 'editingChecklistItemBody');

        $this->refreshBoardCards();

        $this->syncUrl();

        $this->broadcastBoardUpdated($card->id);

        $this->resetVersionForm();

        $this->dispatch('toast', type: 'success', message: __($card->is_version ? 'app.board.version_archived' : 'app.board.card_archived'));
    }

    public function toggleCardDone(int $cardId)
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($cardId);

        abort_unless($card->boardId() === $this->board->id, 403);

        Gate::authorize('conclude', $card);

        $becameDone = ! $card->is_done;
        $card->update([
            'is_done' => $becameDone,
            'done_at' => $becameDone ? now() : null,
        ]);

        // Reabrir remove a tarefa das versoes: versao guarda apenas entregas.
        if (! $becameDone) {
            $card->versions()->detach();
        }

        CardActivity::record($card, $becameDone ? 'concluded' : 'reopened');

        $this->reset('editingCardId', 'cardTitle', 'cardDescription', 'cardBranch', 'cardDueDate', 'cardStartDate', 'cardAssignees', 'cardTesters', 'cardTagIds', 'cardSystemId', 'cardPriorityId', 'cardTypeId', 'cardChecklist', 'newChecklistItem', 'cardAttachments', 'newCardAttachment', 'newComment', 'editingCommentId', 'editingCommentBody', 'replyingToCommentId', 'replyComment', 'editingChecklistItemId', 'editingChecklistItemBody');

        $this->refreshBoardCards();

        $this->syncUrl();

        $this->broadcastBoardUpdated($card->id);

        $this->dispatch('toast', type: 'success', message: __('app.board.card_done_toggled'));
    }

    /**
     * Cartoes concluidos do quadro elegiveis para compor uma versao. A busca do
     * modal filtra no cliente, entao a lista vem inteira.
     */
    public function getVersionTaskOptionsProperty()
    {
        $query = Card::query()
            ->whereHas('column', fn ($query) => $query->withoutGlobalScope('active')->where('board_id', $this->board->id))
            ->where('is_done', true)
            ->where('is_version', false)
            ->with(['column:id,name', 'type:id,name,emoji']);

        if ($this->editingVersionId !== null) {
            $query->where('id', '!=', $this->editingVersionId);
        }

        return $query
            ->whereNotIn('id', $this->tasksInOtherVersions())
            ->orderByDesc('done_at')
            ->get();
    }

    /**
     * Tarefas ja vinculadas a versao, inclusive arquivadas. A lista da direita
     * do modal usa esta colecao; o seletor da esquerda continua so com
     * concluidas e ativas.
     */
    private function linkedVersionTasks(Card $version): array
    {
        return $version->versionTasks()
            ->withoutGlobalScope('active')
            ->with(['column:id,name', 'type:id,name,emoji'])
            ->get()
            ->map(fn (Card $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'column' => $task->column?->name,
                'type' => $task->type?->name ?? __('app.board.no_type'),
                'emoji' => $task->type?->emoji,
                'archived' => $task->archived_at !== null,
            ])
            ->values()
            ->all();
    }

    public function openArchivedVersions()
    {
        abort_unless($this->board->isAdmin(Auth::user()), 403);

        $this->archivedVersions = Card::withoutGlobalScope('active')
            ->whereHas('column', fn ($query) => $query->withoutGlobalScope('active')->where('board_id', $this->board->id))
            ->where('is_version', true)
            ->archived()
            ->with('column:id,name')
            ->withCount('versionTasks')
            ->orderByDesc('archived_at')
            ->get()
            ->map(fn (Card $card) => [
                'id' => $card->id,
                'title' => $card->title,
                'column' => $card->column?->name,
                'archived_at' => $card->archived_at->diffForHumans(),
                'tasks_count' => $card->version_tasks_count,
            ])
            ->values()
            ->all();

        $this->showArchivedVersionsModal = true;
    }

    public function closeArchivedVersions()
    {
        $this->showArchivedVersionsModal = false;
        $this->archivedVersions = [];
    }

    public function unarchiveVersion(int $cardId)
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($cardId);
        abort_unless($card->is_version && $card->boardId() === $this->board->id, 403);
        Gate::authorize('archive', $card);

        $card->update(['archived_at' => null]);
        CardActivity::record($card, 'restored');

        $this->openArchivedVersions();
        $this->refreshBoardCards();

        $this->dispatch('toast', type: 'success', message: __('app.board.version_unarchived'));
    }

    public function openArchivedCards()
    {
        abort_unless($this->board->isAdmin(Auth::user()), 403);

        $this->archivedSearch = '';
        $this->archivedLastAt = null;
        $this->archivedLastId = null;
        $this->archivedHasMore = true;
        $this->loadArchivedCards();

        $this->showArchivedModal = true;
    }

    public function updatedArchivedSearch(): void
    {
        if ($this->showArchivedModal) {
            $this->archivedLastAt = null;
            $this->archivedLastId = null;
            $this->archivedHasMore = true;
            $this->loadArchivedCards();
        }
    }

    public function loadMoreArchivedCards(): void
    {
        abort_unless($this->board->isAdmin(Auth::user()), 403);

        if (! $this->archivedHasMore || $this->archivedLastId === null) {
            return;
        }

        $this->loadArchivedCards(append: true);
    }

    private function loadArchivedCards(bool $append = false): void
    {
        $query = Card::withoutGlobalScope('active')
            ->whereHas('column', fn ($query) => $query->withoutGlobalScope('active')->where('board_id', $this->board->id))
            // Versao tem a propria lista ("Versoes arquivadas"); aqui e so tarefa.
            ->where('is_version', false)
            ->with([
                'column' => fn ($query) => $query->withoutGlobalScope('active')->select('id', 'name', 'board_id'),
                'assignees:id,name,email,avatar_path',
                'testers:id,name,email,avatar_path',
                'tags',
                'system',
                'priority',
                'type',
            ])
            ->archived();

        $search = trim($this->archivedSearch);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($query) use ($like) {
                $query->where('title', 'like', $like)
                    ->orWhereHas('column', fn ($query) => $query->withoutGlobalScope('active')->where('name', 'like', $like))
                    ->orWhereHas('tags', fn ($query) => $query->where('name', 'like', $like));
            });
        }

        $query->orderByDesc('archived_at')->orderByDesc('id');

        if ($append && $this->archivedLastAt !== null) {
            $query->where(function ($query) {
                $query->where('archived_at', '<', $this->archivedLastAt)
                    ->orWhere(fn ($query) => $query->where('archived_at', $this->archivedLastAt)->where('id', '<', $this->archivedLastId));
            });
        }

        $perPage = 20;
        $cards = $query->limit($perPage + 1)->get();

        $this->archivedHasMore = $cards->count() > $perPage;
        $cards = $cards->take($perPage)->values();

        $mapped = $cards->map(fn (Card $card) => [
            'id' => $card->id,
            'title' => $card->title,
            'column' => $card->column->name,
            'archived_at' => $card->archived_at->diffForHumans(),
            'is_done' => $card->is_done,
            'tags' => $card->tags->map(fn ($tag) => ['id' => $tag->id, 'emoji' => $tag->emoji, 'name' => $tag->name, 'color' => $tag->color])->values()->all(),
            'system' => $card->system ? ['icon' => $card->system->iconUrl(), 'emoji' => $card->system->emoji, 'name' => $card->system->name, 'color' => $card->system->color] : null,
            'priority' => $card->priority ? ['name' => $card->priority->name, 'color' => $card->priority->color] : null,
            'type' => $card->type ? ['emoji' => $card->type->emoji, 'name' => $card->type->name, 'color' => $card->type->color] : null,
        ])->values()->all();

        $this->archivedCards = $append
            ? array_merge($this->archivedCards, $mapped)
            : $mapped;

        if ($cards->isNotEmpty()) {
            $last = $cards->last();
            $this->archivedLastAt = $last->getRawOriginal('archived_at');
            $this->archivedLastId = $last->id;
        }
    }

    public function closeArchivedCards()
    {
        $this->showArchivedModal = false;
        $this->archivedCards = [];
        $this->archivedSearch = '';
        $this->archivedLastAt = null;
        $this->archivedLastId = null;
        $this->archivedHasMore = false;
    }

    public function archiveColumn(Column $column)
    {
        abort_unless($column->board_id === $this->board->id, 403);
        Gate::authorize('delete', $column);

        $column->update(['archived_at' => now()]);

        $this->reset('editingColumnId', 'editingColumnName', 'editingColumnEmoji');
        $this->refreshBoardCards();

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.column_archived'));
    }

    public function openArchivedColumns()
    {
        abort_unless($this->board->isAdmin(Auth::user()), 403);

        $columns = Column::withoutGlobalScope('active')
            ->where('board_id', $this->board->id)
            ->withCount(['cards' => fn ($query) => $query->withoutGlobalScope('active')])
            ->archived()
            ->orderByDesc('archived_at')
            ->get();

        $this->archivedColumns = $columns->map(fn (Column $column) => [
            'id' => $column->id,
            'name' => $column->name,
            'emoji' => $column->emoji,
            'archived_at' => $column->archived_at->diffForHumans(),
            'cards_count' => $column->cards_count,
        ])->values()->all();

        $this->showArchivedColumnsModal = true;
    }

    public function closeArchivedColumns()
    {
        $this->showArchivedColumnsModal = false;
        $this->archivedColumns = [];
    }

    public function openArchivedColumnCards(int $columnId)
    {
        abort_unless($this->board->isAdmin(Auth::user()), 403);

        $column = Column::withoutGlobalScope('active')->findOrFail($columnId);

        abort_unless($column->board_id === $this->board->id, 403);

        $cards = Card::withoutGlobalScope('active')
            ->where('column_id', $column->id)
            ->with(['tags', 'system', 'priority', 'type'])
            ->orderBy('position')
            ->get();

        $this->archivedColumnCards = $cards->map(fn (Card $card) => [
            'id' => $card->id,
            'title' => $card->title,
            'archived' => $card->archived_at !== null,
            'is_done' => $card->is_done,
            'tags' => $card->tags->map(fn ($tag) => ['id' => $tag->id, 'emoji' => $tag->emoji, 'name' => $tag->name, 'color' => $tag->color])->values()->all(),
            'system' => $card->system ? ['icon' => $card->system->iconUrl(), 'emoji' => $card->system->emoji, 'name' => $card->system->name, 'color' => $card->system->color] : null,
            'priority' => $card->priority ? ['name' => $card->priority->name, 'color' => $card->priority->color] : null,
            'type' => $card->type ? ['emoji' => $card->type->emoji, 'name' => $card->type->name, 'color' => $card->type->color] : null,
        ])->values()->all();

        $this->archivedColumnCardsTitle = $column->name;
        $this->showArchivedColumnCardsModal = true;
    }

    public function closeArchivedColumnCards()
    {
        $this->showArchivedColumnCardsModal = false;
        $this->archivedColumnCards = [];
        $this->archivedColumnCardsTitle = null;
    }

    public function openArchivedCardFromColumnList(int $cardId)
    {
        abort_unless($this->board->isAdmin(Auth::user()), 403);

        $this->closeArchivedColumnCards();
        $this->closeArchivedColumns();

        $this->openEditCard($cardId);
    }

    public function unarchiveColumn(int $columnId)
    {
        abort_unless($this->board->isAdmin(Auth::user()), 403);

        $column = Column::withoutGlobalScope('active')->findOrFail($columnId);

        abort_unless($column->board_id === $this->board->id, 403);

        $column->update(['archived_at' => null]);

        $this->archivedColumns = array_values(array_filter($this->archivedColumns, fn ($c) => $c['id'] !== $columnId));

        $this->refreshBoardCards();

        $this->broadcastBoardUpdated();

        $this->dispatch('toast', type: 'success', message: __('app.board.column_restored'));
    }

    public function toggleMovePanel()
    {
        $card = $this->editingCardId ? Card::withoutGlobalScope('active')->find($this->editingCardId) : null;
        if ($card) {
            Gate::authorize('moveCopyBetweenBoards', $card);
        } else {
            abort_unless($this->board->isAdmin(Auth::user()) || $this->board->userCan(Auth::user(), BoardPermission::MOVE_COPY_BETWEEN_BOARDS), 403);
        }

        $this->showMovePanel = ! $this->showMovePanel;
        // Abre ja no quadro atual: mover/copiar para outra lista do mesmo
        // quadro e o caso mais comum, e sem isso o quadro atual nem aparecia.
        $this->moveTargetBoardId = $this->showMovePanel ? $this->board->id : null;
        $this->moveTargetColumnId = null;
    }

    public function moveCardToBoard(int $cardId)
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($cardId);

        Gate::authorize('moveCopyBetweenBoards', $card);

        $targetColumn = $this->resolveMoveTarget($card);

        $sourceColumnId = $card->column_id;

        DB::transaction(function () use ($card, $targetColumn) {
            $scalars = $this->cardScalarsMappedTo($card, $targetColumn->board);

            $card->update(array_merge($scalars, [
                'column_id' => $targetColumn->id,
                'position' => $this->nextPositionIn($targetColumn),
            ]));

            $this->applyColumnAutomation($card);

            $card->tags()->sync($this->tagIdsMappedTo($card, $targetColumn->board));
        });

        Card::where('column_id', $sourceColumnId)
            ->orderBy('position')
            ->get()
            ->each(fn (Card $item, int $index) => $item->update(['position' => $index]));

        $this->closeCardModal();
        $this->refreshBoardCards();
        $this->syncUrl();

        $this->broadcastBoardUpdated($card->id);
        $this->broadcastBoardUpdated(cardId: $card->id, boardId: $targetColumn->board_id);

        $this->dispatch('toast', type: 'success', message: $targetColumn->board_id === $this->board->id
            ? __('app.board.card_moved_same_board')
            : __('app.board.card_moved'));
    }

    public function copyCardToBoard(int $cardId)
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($cardId);

        Gate::authorize('moveCopyBetweenBoards', $card);

        $targetColumn = $this->resolveMoveTarget($card);

        $newCard = null;

        DB::transaction(function () use ($card, $targetColumn, &$newCard) {
            $scalars = $this->cardScalarsMappedTo($card, $targetColumn->board);

            $newCard = $targetColumn->cards()->create(array_merge($scalars, [
                'position' => $this->nextPositionIn($targetColumn),
            ]));

            $newCard->tags()->sync($this->tagIdsMappedTo($card, $targetColumn->board));

            $newCard->assignees()->syncWithPivotValues(
                $card->assignees()->pluck('users.id')->all(),
                ['role' => 'developer']
            );
            $newCard->testers()->syncWithPivotValues(
                $card->testers()->pluck('users.id')->all(),
                ['role' => 'tester']
            );

            foreach ($card->checklistItems as $item) {
                $newCard->checklistItems()->create([
                    'title' => $item->title,
                    'is_done' => $item->is_done,
                    'position' => $item->position,
                ]);
            }
        });

        $this->toggleMovePanel();
        $this->refreshBoardCards();

        $this->broadcastBoardUpdated($newCard->id);
        $this->broadcastBoardUpdated(cardId: $newCard->id, boardId: $targetColumn->board_id);

        $this->dispatch('toast', type: 'success', message: $targetColumn->board_id === $this->board->id
            ? __('app.board.card_copied_same_board')
            : __('app.board.card_copied'));
    }

    private function resolveMoveTarget(Card $card): Column
    {
        abort_unless($this->board->id === $card->boardId(), 403);
        Gate::authorize('moveCopyBetweenBoards', $card);

        $targetColumn = $this->moveTargetColumnId
            ? Column::findOrFail($this->moveTargetColumnId)
            : null;

        abort_unless($targetColumn !== null, 403);

        Gate::authorize('create', [Card::class, $targetColumn]);

        return $targetColumn;
    }

    private function nextPositionIn(Column $column): int
    {
        return (Card::withoutGlobalScope('active')->where('column_id', $column->id)->max('position') ?? -1) + 1;
    }

    /**
     * Applies every automation rule configured on the column the card just
     * entered. Rules are collapsed by field, so the last one to touch a
     * field wins instead of overwriting the whole record repeatedly.
     */
    private function applyColumnAutomation(Card $card): void
    {
        $column = $card->columnIgnoringArchive();
        $rules = $column?->automations()->with('tag')->get() ?? collect();

        if ($rules->isEmpty()) {
            return;
        }

        $changes = [];
        $tagIds = [];
        $applied = [];

        foreach ($rules as $rule) {
            if ($rule->action === AutomationAction::ADD_TAG) {
                if ($rule->tag_id) {
                    $tagIds[] = $rule->tag_id;
                }
                continue;
            }

            $applied[] = $rule->action->logLabel($rule->offset);

            $changes = array_merge($changes, match ($rule->action) {
                AutomationAction::SET_START_DATE => ['start_date' => today()->addDays($rule->offset)],
                AutomationAction::SET_DUE_DATE => ['due_date' => today()->addDays($rule->offset)],
                AutomationAction::CLEAR_START_DATE => ['start_date' => null],
                AutomationAction::CLEAR_DUE_DATE => ['due_date' => null],
                AutomationAction::MARK_DONE => ['is_done' => true],
                AutomationAction::MARK_NOT_DONE => ['is_done' => false],
                AutomationAction::ARCHIVE => ['archived_at' => now()],
            });
        }

        if (array_key_exists('is_done', $changes)) {
            $changes['done_at'] = $changes['is_done'] ? now() : null;
        }

        if ($changes !== []) {
            $card->update($changes);
        }

        if ($tagIds !== []) {
            $boardId = $column?->board_id ?? $this->board->id;
            $validTagIds = Tag::where('board_id', $boardId)->whereIn('id', $tagIds)->pluck('id')->all();
            if ($validTagIds !== []) {
                $card->tags()->syncWithoutDetaching($validTagIds);

                foreach ($rules as $rule) {
                    if ($rule->action === AutomationAction::ADD_TAG && in_array($rule->tag_id, $validTagIds, true)) {
                        $applied[] = $rule->action->logLabel(tagName: $rule->tag?->name);
                    }
                }
            }
        }

        if ($applied !== []) {
            CardActivity::record($card, 'automation', [
                'rules' => $applied,
            ], system: true);
        }
    }

    private function cardScalarsMappedTo(Card $source, Board $target): array
    {
        $priority = $source->priority
            ? $target->priorities()->where('name', $source->priority->name)->first()
            : null;

        $system = $source->system
            ? $target->systems()->where('name', $source->system->name)->first()
            : null;

        $type = $source->type
            ? $target->types()->where('name', $source->type->name)->first()
            : null;

        return [
            'title' => $source->title,
            'description' => $source->description,
            'branch' => $source->branch,
            'due_date' => $source->due_date,
            'start_date' => $source->start_date,
            'priority_id' => $priority?->id,
            'system_id' => $system?->id,
            'type_id' => $type?->id,
            'archived_at' => $source->archived_at,
        ];
    }

    private function tagIdsMappedTo(Card $source, Board $target): array
    {
        $targetByName = $target->tags()->pluck('id', 'name');

        return $source->tags
            ->pluck('name')
            ->map(fn (string $name) => $targetByName[$name] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    public function unarchiveCard(int $cardId)
    {
        $card = Card::withoutGlobalScope('active')->findOrFail($cardId);

        abort_unless($card->boardId() === $this->board->id, 403);

        Gate::authorize('archive', $card);

        $card->update(['archived_at' => null]);
        CardActivity::record($card, 'restored');

        $this->archivedCards = array_values(array_filter($this->archivedCards, fn ($c) => $c['id'] !== $cardId));

        $this->refreshBoardCards();

        $this->broadcastBoardUpdated($cardId);

        if ($this->editingCardId === $cardId) {
            $this->closeCardModal();
            $this->syncUrl();
        }

        $this->dispatch('toast', type: 'success', message: __('app.board.card_restored'));
    }

    public function moveCard(int $cardId, int $targetColumnId, int $position)
    {
        $card = Card::findOrFail($cardId);

        Gate::authorize('move', $card);

        $targetColumn = Column::findOrFail($targetColumnId);

        abort_unless(
            $card->boardId() === $this->board->id
                && $targetColumn->board_id === $this->board->id,
            403
        );

        $position = max(0, $position);

        if ($card->column_id === $targetColumn->id) {
            $cards = $targetColumn->cards()->whereKeyNot($card->id)->orderBy('position')->get();
            $cards->splice($position, 0, collect([$card]));

            foreach ($cards->values() as $index => $item) {
                $item->update(['position' => $index]);
            }
        } else {
            $fromColumn = $card->columnIgnoringArchive();
            $sourceCards = $card->columnIgnoringArchive()->cards()->whereKeyNot($card->id)->orderBy('position')->get();

            foreach ($sourceCards as $index => $item) {
                $item->update(['position' => $index]);
            }

            $targetCards = $targetColumn->cards()
                ->whereKeyNot($card->id)
                ->orderBy('position')
                ->get();

            $position = min($position, $targetCards->count());

            $card->update([
                'column_id' => $targetColumn->id,
                'position' => $position,
            ]);

            $this->applyColumnAutomation($card);

            CardActivity::record($card, 'moved', [
                'from_column' => $fromColumn?->name,
                'to_column' => $targetColumn->name,
            ]);

            $targetCards->splice($position, 0, collect([$card]));

            foreach ($targetCards->values() as $index => $item) {
                $item->update(['position' => $index]);
            }
        }

        $this->board->refresh()->load([
            'columns.cards' => fn ($query) => $query->whereNull('archived_at')->withCount(['comments', 'attachments']),
            'columns.cards.assignees:id,name,email,avatar_path',
            'columns.cards.testers:id,name,email,avatar_path',
            'columns.cards.system',
            'columns.cards.priority',
            'columns.cards.type',
            'columns.cards.checklistItems',
        ]);

        $this->broadcastBoardUpdated($card->id);
    }

    private function notifyMentionedInComment(Card $card, CardComment $comment)
    {
        $boardMembers = $this->board->users()->get(['users.id', 'users.name']);

        $ids = Mentions::mentionedUsers($comment->body, $boardMembers);

        if ($ids !== []) {
            $recipients = User::whereIn('id', $ids)
                ->where('id', '!=', Auth::id())
                ->get();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new Mentioned(Auth::user(), $this->board, $card, $comment));

                foreach ($recipients as $recipient) {
                    event(new NotificationReceived($recipient->id));
                }
            }
        }
    }

    /**
     * Notifica apenas as menções que entraram agora: quem já estava citado na
     * descrição antiga não recebe nada, senão todo save reenviaria a mesma
     * notificação. Devolve os ids novos para quem chamou poder evita-los
     * (quem alterou a descrição não precisa levar o aviso geral em dobro).
     */
    private function notifyMentionedInDescription(Card $card, ?string $old, ?string $new): array
    {
        $boardMembers = $this->board->users()->get(['users.id', 'users.name']);

        $ids = array_values(array_diff(
            Mentions::mentionedUsers((string) $new, $boardMembers),
            Mentions::mentionedUsers((string) $old, $boardMembers),
        ));

        if ($ids === []) {
            return [];
        }

        $recipients = User::whereIn('id', $ids)
            ->where('id', '!=', Auth::id())
            ->get();

        if ($recipients->isEmpty()) {
            return $ids;
        }

        Notification::send($recipients, new Mentioned(Auth::user(), $this->board, $card));

        foreach ($recipients as $recipient) {
            event(new NotificationReceived($recipient->id));
        }

        return $ids;
    }

    /**
     * Quem esta vinculado ao cartao -- desenvolvedores e testadores -- recebe
     * um aviso quando a descricao muda. O autor da edicao e quem acabou de ser
     * mencionado (ja avisado acima) ficam de fora.
     */
    private function notifyDescriptionChanged(Card $card, array $excludeIds = [])
    {
        $excludeIds = array_map('intval', $excludeIds);

        $recipients = $card->assignees()->get()
            ->merge($card->testers()->get())
            ->reject(fn (User $user) => $user->id === Auth::id() || in_array($user->id, $excludeIds, true))
            ->unique('id');

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new DescriptionChanged(Auth::user(), $this->board, $card));

        foreach ($recipients as $recipient) {
            event(new NotificationReceived($recipient->id));
        }
    }

    /**
     * Quem esta vinculado ao cartao -- desenvolvedores e testadores -- recebe
     * um aviso quando um arquivo novo chega. O autor do upload fica de fora.
     */
    private function notifyAttachmentAdded(Card $card, CardAttachment $attachment)
    {
        $recipients = $card->assignees()->get()
            ->merge($card->testers()->get())
            ->reject(fn (User $user) => $user->id === Auth::id())
            ->unique('id');

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new AttachmentAdded(Auth::user(), $this->board, $card, $attachment));

        foreach ($recipients as $recipient) {
            event(new NotificationReceived($recipient->id));
        }
    }

    private function sendAssignmentNotifications(Card $card, string $role, array $oldIds, array $newIds)
    {
        $actor = Auth::user();

        foreach (array_diff($newIds, $oldIds) as $userId) {
            if ((int) $userId !== (int) $actor->id) {
                $user = User::find($userId);

                if ($user) {
                    $user->notify(new CardAssignment($actor, $this->board, $card, $role, true));
                    event(new NotificationReceived($user->id));
                }
            }
        }

        foreach (array_diff($oldIds, $newIds) as $userId) {
            if ((int) $userId !== (int) $actor->id) {
                $user = User::find($userId);

                if ($user) {
                    $user->notify(new CardAssignment($actor, $this->board, $card, $role, false));
                    event(new NotificationReceived($user->id));
                }
            }
        }
    }

    public function with(): array
    {
        $user = Auth::user();
        $card = $this->editingCardId ? Card::withoutGlobalScope('active')->find($this->editingCardId) : null;
        $editingVersion = $this->editingVersionId ? Card::withoutGlobalScope('active')->find($this->editingVersionId) : null;
        $isAdmin = $this->board->isAdmin($user);

        if ($this->showCardLogModal && $this->cardLogCardId) {
            $this->loadCardLogEntries($this->cardLogCardId);
        }

        $canMoveCopy = $card ? Gate::allows('moveCopyBetweenBoards', $card) : ($isAdmin || $this->board->userCan($user, BoardPermission::MOVE_COPY_BETWEEN_BOARDS));
        $moveTargetBoards = $canMoveCopy
            ? Board::orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$this->board->id])
                ->orderBy('name')->get()
                ->filter(fn (Board $board) => $board->isMember($user))
                ->values()
                ->all()
            : [];

        $moveTargetColumns = $canMoveCopy && $this->moveTargetBoardId
            ? Column::where('board_id', $this->moveTargetBoardId)->orderBy('position')->get(['id', 'name', 'emoji'])
            : [];

        $boardMembers = $this->board->users()->get(['users.id', 'users.name', 'users.email', 'users.avatar_path']);
        $canEditAll = $card ? $this->canEditCardFully($card, $user) : $isAdmin;
        $canEditLimited = $card ? $this->canEditCardLimited($card, $user) : $isAdmin;
        $editingCardVersions = $card && $card->is_done
            ? $card->versions()->withoutGlobalScope('active')->pluck('cards.title')->all()
            : [];

        return [
            'boardMembers' => $boardMembers,
            'boardMemberOptions' => $boardMembers->map(fn ($member) => ['id' => $member->id, 'name' => $member->name, 'avatar_path' => $member->avatar_path])->values()->all(),
            'mentionNames' => $boardMembers->pluck('name')->filter()->values()->all(),
            'canManageChecklist' => $card !== null && Gate::allows('manageChecklist', $card),
            'canToggleChecklist' => $card !== null && Gate::allows('toggleChecklist', $card),
            'canAttach' => $card !== null && Gate::allows('attach', $card),
            'canComment' => $card !== null && Gate::allows('comment', $card),
            'canEditAll' => $canEditAll,
            'canEditLimited' => $canEditLimited,
            'canMoveCard' => $card !== null && Gate::allows('move', $card),
            'canConcludeCard' => $card !== null && Gate::allows('conclude', $card),
            'canArchiveCard' => $card !== null && Gate::allows('archive', $card),
            'canDeleteCard' => $card !== null && Gate::allows('delete', $card),
            'canMoveCopyCard' => $card !== null && Gate::allows('moveCopyBetweenBoards', $card),
            'canViewHistory' => $card !== null && Gate::allows('viewHistory', $card),
            'canCreateVersion' => $isAdmin || $this->board->userCan($user, BoardPermission::CREATE_VERSION),
            // Ao criar (sem versao aberta) o modal e usado por admin, que abriu
            // pelo botao; sem isso o formulario nasce `inert`.
            'canEditVersionTasks' => $editingVersion !== null
                ? $this->canEditVersionTasks($editingVersion, $user)
                : $isAdmin,
            'canEditVersionFully' => $editingVersion !== null
                ? $this->canEditCardFully($editingVersion, $user)
                : $isAdmin,
            'canEditVersionLimited' => $editingVersion !== null
                ? $this->canEditCardLimited($editingVersion, $user)
                : $isAdmin,
            'canManageVersionChecklist' => $editingVersion !== null && Gate::allows('manageChecklist', $editingVersion),
            'canToggleVersionChecklist' => $editingVersion !== null && Gate::allows('toggleChecklist', $editingVersion),
            'canMoveVersion' => $editingVersion !== null && Gate::allows('move', $editingVersion),
            'canArchiveVersion' => $editingVersion !== null && Gate::allows('archive', $editingVersion),
            'canDeleteVersion' => $editingVersion !== null && Gate::allows('delete', $editingVersion),
            'canViewVersionHistory' => $editingVersion !== null && Gate::allows('viewHistory', $editingVersion),
            'editingCardArchived' => $card !== null && $card->archived_at !== null,
            'editingCardDone' => $card !== null && $card->is_done,
            'editingCardLocked' => $card !== null && $card->isLocked(),
            'editingCardVersions' => $editingCardVersions,
            'editingVersionLocked' => $editingVersion !== null && $editingVersion->archived_at !== null,
            'moveTargetBoards' => $moveTargetBoards,
            'moveTargetColumns' => $moveTargetColumns,
        ];
    }
}
