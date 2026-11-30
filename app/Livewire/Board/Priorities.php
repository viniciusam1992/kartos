<?php

namespace App\Livewire\Board;

use App\Models\Board;
use App\Models\Priority;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Priorities extends Component
{
    #[Layout('layouts.app')]
    #[Title('app.titles.priorities')]

    public Board $board;

    public bool $showPriorityModal = false;

    public ?int $editingPriorityId = null;

    public string $name = '';

    public string $color = '#ef4444';

    public int $sort = 1;

    public function mount(Board $board)
    {
        Gate::authorize('managePriorities', $board);

        $this->board = $board;
    }

    public function getPrioritiesProperty()
    {
        return $this->board->priorities()->get();
    }

    public function getColorOptionsProperty(): array
    {
        return Lang::get('app.tags.color_options');
    }

    public function openCreateModal()
    {
        $this->editingPriorityId = null;
        $this->name = '';
        $this->color = '#ef4444';
        $this->sort = 1;
        $this->resetValidation();
        $this->showPriorityModal = true;
    }

    public function openEditModal(Priority $priority)
    {
        $this->editingPriorityId = $priority->id;
        $this->name = $priority->name;
        $this->color = $priority->color;
        $this->sort = $priority->sort;
        $this->resetValidation();
        $this->showPriorityModal = true;
    }

    public function closeModal()
    {
        $this->showPriorityModal = false;
        $this->editingPriorityId = null;
        $this->name = '';
        $this->color = '#ef4444';
        $this->sort = 1;
        $this->resetValidation();
    }

    public function savePriority()
    {
        Gate::authorize('managePriorities', $this->board);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('priorities', 'name')
                ->where('board_id', $this->board->id)
                ->ignore($this->editingPriorityId)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort' => ['required', 'integer', 'min:1'],
        ]);

        if ($this->editingPriorityId) {
            $priority = $this->board->priorities()->findOrFail($this->editingPriorityId);
            $priority->update($validated);

            $message = __('app.priorities.priority_updated');
        } else {
            $this->board->priorities()->create($validated);

            $message = __('app.priorities.priority_created');
        }

        $this->closeModal();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function deletePriority(Priority $priority)
    {
        Gate::authorize('managePriorities', $this->board);

        abort_unless($priority->board_id === $this->board->id, 403);

        $priority->delete();

        if ($this->editingPriorityId === $priority->id) {
            $this->closeModal();
        }

        $this->dispatch('toast', type: 'success', message: __('app.priorities.priority_deleted'));
    }

    public function render()
    {
        return view('livewire.board.priorities');
    }
}