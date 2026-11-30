<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Livewire\Profile;
use App\Models\Board;
use App\Models\Card;
use App\Models\CardAttachment;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function boardFor(User $user): Board
    {
        $board = Board::create(['name' => 'Board '.$user->id]);
        $board->users()->attach($user->id, ['role' => 'admin']);

        return $board;
    }

    private function cardOn(Board $board): Card
    {
        $column = Column::create(['board_id' => $board->id, 'name' => 'Coluna', 'position' => 0]);

        return Card::create(['column_id' => $column->id, 'title' => 'Tarefa', 'position' => 0]);
    }

    public function test_open_edit_card_recusa_card_de_outro_quadro(): void
    {
        $user = User::factory()->create();
        $outro = User::factory()->create();

        $board = $this->boardFor($user);
        $outroBoard = $this->boardFor($outro);
        $outroCard = $this->cardOn($outroBoard);

        $component = Livewire::actingAs($user)->test(Show::class, ['board' => $board]);

        try {
            $component->call('openEditCard', $outroCard->id);
        } catch (\Throwable) {
            // 403 esperado
        }

        $this->assertNull($component->get('editingCardId'));
    }

    public function test_upload_de_anexo_recusa_html(): void
    {
        $user = User::factory()->create();
        $board = $this->boardFor($user);
        $card = $this->cardOn($board);

        Livewire::actingAs($user)->test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->set('newCardAttachment', UploadedFile::fake()->createWithContent('pagina.html', '<script>alert(1)</script>'))
            ->call('uploadAttachment')
            ->assertHasErrors('newCardAttachment');

        $this->assertSame(0, $card->attachments()->count());
    }

    public function test_anexo_nao_imagem_e_servido_como_download(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $board = $this->boardFor($user);
        $card = $this->cardOn($board);

        Storage::disk('local')->put('card-attachments/arquivo.pdf', '%PDF-1.4');

        $attachment = $card->attachments()->create([
            'user_id' => $user->id,
            'original_name' => 'arquivo.pdf',
            'stored_name' => 'arquivo.pdf',
            'mime_type' => 'application/pdf',
            'size' => 8,
        ]);

        $response = $this->actingAs($user)->get(route('attachments.show', $attachment));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment', $response->headers->get('content-disposition'));
    }

    public function test_upload_de_video_e_aceito(): void
    {
        $user = User::factory()->create();
        $board = $this->boardFor($user);
        $card = $this->cardOn($board);

        Livewire::actingAs($user)->test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id)
            ->set('newCardAttachment', UploadedFile::fake()->create('video.mp4', 1024, 'video/mp4'))
            ->call('uploadAttachment')
            ->assertHasNoErrors();

        $this->assertSame(1, $card->attachments()->count());
    }

    public function test_video_e_servido_inline(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $board = $this->boardFor($user);
        $card = $this->cardOn($board);

        Storage::disk('local')->put('card-attachments/video.mp4', 'video');

        $attachment = $card->attachments()->create([
            'user_id' => $user->id,
            'original_name' => 'video.mp4',
            'stored_name' => 'video.mp4',
            'mime_type' => 'video/mp4',
            'size' => 5,
        ]);

        $response = $this->actingAs($user)->get(route('attachments.show', $attachment));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline', $response->headers->get('content-disposition'));
    }

    public function test_anexo_imagem_continua_inline(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $board = $this->boardFor($user);
        $card = $this->cardOn($board);

        Storage::disk('local')->put('card-attachments/foto.png', 'png');

        $attachment = $card->attachments()->create([
            'user_id' => $user->id,
            'original_name' => 'foto.png',
            'stored_name' => 'foto.png',
            'mime_type' => 'image/png',
            'size' => 3,
        ]);

        $response = $this->actingAs($user)->get(route('attachments.show', $attachment));

        $response->assertOk();
        $this->assertStringStartsWith('inline', $response->headers->get('content-disposition'));
    }

    public function test_svg_de_anexo_nao_e_tratado_como_imagem(): void
    {
        $attachment = new CardAttachment(['mime_type' => 'image/svg+xml']);

        $this->assertFalse($attachment->isImage());
    }

    public function test_avatar_svg_e_limpo_antes_de_salvar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)">'
            .'<script>alert(1)</script><rect width="10" height="10" fill="red"/></svg>';

        Livewire::actingAs($user)->test(Profile::class)
            ->set('avatar', UploadedFile::fake()->createWithContent('avatar.svg', $svg))
            ->call('uploadAvatar')
            ->assertHasNoErrors();

        $files = Storage::disk('public')->files('avatars');
        $this->assertCount(1, $files);

        $content = Storage::disk('public')->get($files[0]);
        $this->assertStringNotContainsString('<script', $content);
        $this->assertStringNotContainsString('onload', $content);
        $this->assertStringContainsString('<rect', $content);
    }

    public function test_avatar_recusa_arquivo_que_nao_e_imagem(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Profile::class)
            ->set('avatar', UploadedFile::fake()->createWithContent('avatar.html', '<html></html>'))
            ->call('uploadAvatar')
            ->assertHasErrors('avatar');

        $this->assertSame([], Storage::disk('public')->files('avatars'));
    }

    public function test_troca_de_email_exige_senha_atual(): void
    {
        $user = User::factory()->create([
            'email' => 'antigo@example.com',
            'password' => Hash::make('segredo123'),
        ]);

        Livewire::actingAs($user)->test(Profile::class)
            ->set('email', 'novo@example.com')
            ->call('updateProfile')
            ->assertHasErrors('emailPassword');

        $this->assertSame('antigo@example.com', $user->fresh()->email);

        Livewire::actingAs($user)->test(Profile::class)
            ->set('email', 'novo@example.com')
            ->set('emailPassword', 'segredo123')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $this->assertSame('novo@example.com', $user->fresh()->email);
    }
}
