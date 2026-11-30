<?php

namespace App\Livewire\Board;

use App\Models\Board;
use App\Models\Tag;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Tags extends Component
{
    #[Layout('layouts.app')]
    #[Title('app.titles.tags')]

    public Board $board;

    public bool $showTagModal = false;

    public ?int $editingTagId = null;

    public string $name = '';

    public string $color = '#ef4444';

    public ?string $emoji = null;

    public function mount(Board $board)
    {
        Gate::authorize('manageTags', $board);

        $this->board = $board;
    }

    public function getTagsProperty()
    {
        return $this->board->tags()->orderBy('name')->get();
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
        $this->editingTagId = null;
        $this->name = '';
        $this->color = '#ef4444';
        $this->emoji = '';
        $this->resetValidation();
        $this->showTagModal = true;
    }

    public function openEditModal(Tag $tag)
    {
        $this->editingTagId = $tag->id;
        $this->name = $tag->name;
        $this->color = $tag->color;
        $this->emoji = $tag->emoji;
        $this->resetValidation();
        $this->showTagModal = true;
    }

    public function closeModal()
    {
        $this->showTagModal = false;
        $this->editingTagId = null;
        $this->name = '';
        $this->color = '#ef4444';
        $this->emoji = '';
        $this->resetValidation();
    }

    public function saveTag()
    {
        Gate::authorize('manageTags', $this->board);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('tags', 'name')
                ->where('board_id', $this->board->id)
                ->ignore($this->editingTagId)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'emoji' => ['nullable', 'string', 'max:16'],
        ]);

        if ($this->editingTagId) {
            $tag = $this->board->tags()->findOrFail($this->editingTagId);
            $tag->update($validated);

            $message = __('app.tags.tag_updated');
        } else {
            $this->board->tags()->create($validated);

            $message = __('app.tags.tag_created');
        }

        $this->closeModal();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function deleteTag(Tag $tag)
    {
        Gate::authorize('manageTags', $this->board);

        abort_unless($tag->board_id === $this->board->id, 403);

        $tag->delete();

        if ($this->editingTagId === $tag->id) {
            $this->closeModal();
        }

        $this->dispatch('toast', type: 'success', message: __('app.tags.tag_deleted'));
    }

    public function render()
    {
        return view('livewire.board.tags');
    }
}