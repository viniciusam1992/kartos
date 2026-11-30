<?php

namespace App\Livewire\Board;

use App\Models\Board;
use App\Models\Type;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Types extends Component
{
    #[Layout('layouts.app')]
    #[Title('app.titles.types')]

    public Board $board;

    public bool $showTypeModal = false;

    public ?int $editingTypeId = null;

    public string $name = '';

    public string $color = '#e2e8f0';

    public ?string $emoji = null;

    public function mount(Board $board)
    {
        Gate::authorize('manageTypes', $board);

        $this->board = $board;
    }

    public function getTypesProperty()
    {
        return $this->board->types()->get();
    }

    public function getColorOptionsProperty(): array
    {
        return Lang::get('app.tags.color_options');
    }

    public function getEmojiOptionsProperty(): array
    {
        return Lang::get('app.tags.emoji_options');
    }

    public function openCreateModal()
    {
        $this->editingTypeId = null;
        $this->name = '';
        $this->color = '#e2e8f0';
        $this->emoji = '';
        $this->resetValidation();
        $this->showTypeModal = true;
    }

    public function openEditModal(Type $type)
    {
        $this->editingTypeId = $type->id;
        $this->name = $type->name;
        $this->color = $type->color;
        $this->emoji = $type->emoji;
        $this->resetValidation();
        $this->showTypeModal = true;
    }

    public function closeModal()
    {
        $this->showTypeModal = false;
        $this->editingTypeId = null;
        $this->name = '';
        $this->color = '#e2e8f0';
        $this->emoji = '';
        $this->resetValidation();
    }

    public function saveType()
    {
        Gate::authorize('manageTypes', $this->board);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('types', 'name')
                ->where('board_id', $this->board->id)
                ->ignore($this->editingTypeId)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'emoji' => ['nullable', 'string', 'max:16'],
        ]);

        if ($this->editingTypeId) {
            $type = $this->board->types()->findOrFail($this->editingTypeId);
            $type->update($validated);

            $message = __('app.types.type_updated');
        } else {
            $this->board->types()->create($validated);

            $message = __('app.types.type_created');
        }

        $this->closeModal();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function deleteType(Type $type)
    {
        Gate::authorize('manageTypes', $this->board);

        abort_unless($type->board_id === $this->board->id, 403);

        $type->delete();

        if ($this->editingTypeId === $type->id) {
            $this->closeModal();
        }

        $this->dispatch('toast', type: 'success', message: __('app.types.type_deleted'));
    }

    public function render()
    {
        return view('livewire.board.types');
    }
}