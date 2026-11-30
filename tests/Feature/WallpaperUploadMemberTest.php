<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Column;
use App\Models\User;
use App\Policies\BoardPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

class WallpaperUploadMemberTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    public function test_member_cannot_upload_wallpaper(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $board = Board::create(['name' => 'Wall Board', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        Column::create(['board_id' => $board->id, 'name' => 'To Do', 'position' => 0]);
        $member = User::factory()->create();
        $board->users()->attach($member->id, ['role' => 'member']);

        auth()->login($member);

        $component = app(Show::class);
        $component->board = $board;

        $method = new ReflectionMethod(Show::class, 'uploadWallpaper');
        $method->setAccessible(true);
        $component->newWallpaper = UploadedFile::fake()->createWithContent('wall.png', base64_decode(self::PNG));

        Gate::shouldReceive('authorize')
            ->once()
            ->with('manageWallpaper', Mockery::on(fn ($b) => $b->id === $board->id))
            ->andThrow(new \Illuminate\Auth\Access\AuthorizationException());

        try {
            $method->invoke($component);
            $this->fail('Expected AuthorizationException was not thrown.');
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            $this->assertTrue(true);
        }

        Storage::disk('public')->assertDirectoryEmpty('board-wallpapers');
    }

    public function test_policy_allows_only_admins(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $board = Board::create(['name' => 'Wall Board', 'created_by' => $admin->id]);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $board->users()->attach($member->id, ['role' => 'member']);

        $this->assertTrue((new BoardPolicy)->manageWallpaper($admin, $board));
        $this->assertFalse((new BoardPolicy)->manageWallpaper($member, $board));
    }
}