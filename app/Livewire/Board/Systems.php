<?php

namespace App\Livewire\Board;

use App\Models\Board;
use App\Models\System;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class Systems extends Component
{
    #[Layout('layouts.app')]
    #[Title('app.titles.systems')]

    public Board $board;

    public bool $showSystemModal = false;

    public ?int $editingSystemId = null;

    public string $name = '';

    public string $color = '#e2e8f0';

    public $newSystemIcon = null;

    public ?string $systemIcon = null;

    public function mount(Board $board)
    {
        Gate::authorize('manageSystems', $board);

        $this->board = $board;
    }

    public function getSystemsProperty()
    {
        return $this->board->systems()->get();
    }

    public function getColorOptionsProperty(): array
    {
        return Lang::get('app.tags.color_options');
    }

    public function openCreateModal()
    {
        $this->editingSystemId = null;
        $this->name = '';
        $this->color = '#e2e8f0';
        $this->newSystemIcon = null;
        $this->systemIcon = null;
        $this->resetValidation();
        $this->showSystemModal = true;
    }

    public function openEditModal(System $system)
    {
        $this->editingSystemId = $system->id;
        $this->name = $system->name;
        $this->color = $system->color;
        $this->newSystemIcon = null;
        $this->systemIcon = $system->icon;
        $this->resetValidation();
        $this->showSystemModal = true;
    }

    public function closeModal()
    {
        $this->showSystemModal = false;
        $this->editingSystemId = null;
        $this->name = '';
        $this->color = '#e2e8f0';
        $this->newSystemIcon = null;
        $this->systemIcon = null;
        $this->resetValidation();
    }

    public function saveSystem()
    {
        Gate::authorize('manageSystems', $this->board);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('systems', 'name')
                ->where('board_id', $this->board->id)
                ->ignore($this->editingSystemId)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $icon = $this->systemIcon;

        if ($this->newSystemIcon instanceof TemporaryUploadedFile) {
            $this->validate([
                'newSystemIcon' => ['required', 'image', 'mimes:png,jpeg,webp,gif', 'max:5120'],
            ]);

            $this->newSystemIcon->storeAs('favicons', $this->newSystemIcon->hashName(), 'public');

            $icon = $this->newSystemIcon->hashName();

            $this->newSystemIcon = null;
        }

        $validated['icon'] = $icon;

        if ($this->editingSystemId) {
            $system = $this->board->systems()->findOrFail($this->editingSystemId);
            $system->update($validated);

            $message = __('app.systems.system_updated');
        } else {
            $this->board->systems()->create($validated);

            $message = __('app.systems.system_created');
        }

        $this->closeModal();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function removeSystemIcon()
    {
        $this->newSystemIcon = null;
        $this->systemIcon = null;
    }

    public function deleteSystem(System $system)
    {
        Gate::authorize('manageSystems', $this->board);

        abort_unless($system->board_id === $this->board->id, 403);

        $system->delete();

        if ($this->editingSystemId === $system->id) {
            $this->closeModal();
        }

        $this->dispatch('toast', type: 'success', message: __('app.systems.system_deleted'));
    }

    public function render()
    {
        return view('livewire.board.systems');
    }
}