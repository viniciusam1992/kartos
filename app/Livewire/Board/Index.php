<?php

namespace App\Livewire\Board;

use App\Models\Board;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Index extends Component
{
    #[Layout('layouts.app')]
    #[Title('app.titles.boards')]

    public string $name = '';

    public string $description = '';

    public bool $showCreateBoardModal = false;

    public function getBoardsProperty()
    {
        $user = Auth::user();

        return Board::whereHas('users', fn ($query) => $query->where('user_id', $user->id))
            ->withCount('columns')
            ->latest()
            ->get();
    }

    public function canCreateBoards()
    {
        return Auth::user()->canCreateBoards();
    }

    public function openCreateModal()
    {
        $this->showCreateBoardModal = true;
    }

    public function closeCreateModal()
    {
        $this->showCreateBoardModal = false;
    }

    public function createBoard()
    {
        Gate::authorize('create', Board::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $board = Board::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $board->users()->attach(Auth::id(), ['role' => 'admin']);

        $board->columns()->create(['name' => __('app.default_columns.todo'), 'position' => 0]);
        $board->columns()->create(['name' => __('app.default_columns.in_progress'), 'position' => 1]);
        $board->columns()->create(['name' => __('app.default_columns.done'), 'position' => 2]);

        $this->reset('name', 'description');

        $this->closeCreateModal();

        $this->dispatch('toast', type: 'success', message: __('app.dashboard.board_created'));
    }

    public function deleteBoard(Board $board)
    {
        Gate::authorize('delete', $board);

        $board->delete();

        $this->dispatch('toast', type: 'success', message: __('app.dashboard.board_deleted'));
    }

    public function render()
    {
        return view('livewire.board.index');
    }
}
