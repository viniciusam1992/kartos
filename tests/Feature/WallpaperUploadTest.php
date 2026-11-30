<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WallpaperUploadTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private User $admin;
    private Board $board;

    private function fakeImage(string $name = 'wall.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->board = Board::create(['name' => 'Wall Board', 'created_by' => $this->admin->id]);
        $this->board->users()->attach($this->admin->id, ['role' => 'admin']);
        Column::create(['board_id' => $this->board->id, 'name' => 'To Do', 'position' => 0]);

        auth()->login($this->admin);
    }

    public function test_upload_wallpaper(): void
    {
        Storage::fake('public');

        Livewire::test(Show::class, ['board' => $this->board])
            ->set('newWallpaper', $this->fakeImage())
            ->call('uploadWallpaper')
            ->assertHasNoErrors();

        $this->board->refresh();
        $this->assertEquals('custom', $this->board->wallpaper);
        $this->assertNotNull($this->board->wallpaper_image_path);
        Storage::disk('public')->assertExists($this->board->wallpaper_image_path);
    }

    public function test_set_preset_clears_custom_image(): void
    {
        Storage::fake('public');
        $path = 'board-wallpapers/old.jpg';
        Storage::disk('public')->put($path, 'x');
        $this->board->update(['wallpaper' => 'custom', 'wallpaper_image_path' => $path]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('setWallpaper', 'ocean');

        $this->board->refresh();
        $this->assertEquals('ocean', $this->board->wallpaper);
        $this->assertNull($this->board->wallpaper_image_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_remove_wallpaper_image(): void
    {
        Storage::fake('public');
        $path = 'board-wallpapers/old.jpg';
        Storage::disk('public')->put($path, 'x');
        $this->board->update(['wallpaper' => 'custom', 'wallpaper_image_path' => $path]);

        Livewire::test(Show::class, ['board' => $this->board])
            ->call('removeWallpaperImage');

        $this->board->refresh();
        $this->assertEquals('none', $this->board->wallpaper);
        $this->assertNull($this->board->wallpaper_image_path);
        Storage::disk('public')->assertMissing($path);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('wallpaperChanges')]
    public function test_wallpaper_change_reaches_the_browser(string $method, array $args, ?string $expectedPreset): void
    {
        Storage::fake('public');
        $path = 'board-wallpapers/old.jpg';
        Storage::disk('public')->put($path, 'x');
        $this->board->update(['wallpaper' => 'custom', 'wallpaper_image_path' => $path]);

        $component = Livewire::test(Show::class, ['board' => $this->board]);

        if ($method === 'uploadWallpaper') {
            $component->set('newWallpaper', $this->fakeImage());
        }

        // O wallpaper fica em document.body, fora do morphed do Livewire: sem a
        // chamada de JS o banco muda e so o F5 reflete na tela.
        $component->call($method, ...$args);

        $js = $component->effects['xjs'] ?? [];

        $this->assertNotEmpty($js, 'nenhum script emitido: o wallpaper nao chegaria ao browser');
        $this->assertSame(
            'window.kanbanApplyWallpaper',
            $js[0]['expression'],
            'o script emitido tem que ser o que pinta o wallpaper',
        );

        $board = $this->board->refresh();
        $this->assertSame(
            $expectedPreset,
            $board->wallpaper === 'custom' ? 'custom' : $board->wallpaper,
        );
    }

    public function test_receiver_reapplies_wallpaper_on_broadcast(): void
    {
        Storage::fake('public');

        $receiver = User::factory()->create();
        $this->board->users()->attach($receiver->id, ['role' => 'admin']);

        auth()->login($receiver);
        $component = Livewire::test(Show::class, ['board' => $this->board]);

        // Outro dispositivo troca o papel de parede e o broadcast chega aqui.
        $this->board->update(['wallpaper' => 'ocean']);

        $component->call('onBoardUpdated', ['cardId' => null]);

        $js = $component->effects['xjs'] ?? [];

        $this->assertNotEmpty($js, 'o receptor precisa reaplicar o wallpaper no body');
        $this->assertSame('window.kanbanApplyWallpaper', $js[0]['expression']);
    }

    public static function wallpaperChanges(): array
    {
        return [
            'preset' => ['setWallpaper', ['ocean'], 'ocean'],
            'imagem removida' => ['removeWallpaperImage', [], 'none'],
            'upload' => ['uploadWallpaper', [], 'custom'],
        ];
    }
}