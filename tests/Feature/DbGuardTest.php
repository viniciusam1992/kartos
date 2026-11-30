<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DbGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_runs_on_test_database(): void
    {
        $this->assertEquals('kanban_test', config('database.connections.' . config('database.default') . '.database'));
        $this->assertDatabaseCount('users', 0);

        $user = User::factory()->create();
        Board::create(['name' => 'Probe', 'created_by' => $user->id]);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('boards', 1);
    }
}