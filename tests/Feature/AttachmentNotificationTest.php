<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use App\Notifications\AttachmentAdded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Vinculado ao cartao" = desenvolvedor ou testador, ou seja as duas roles do
 * pivot card_user. Quem anexa nao recebe o proprio aviso.
 */
class AttachmentNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Board $board;
    private Card $card;
    private User $actor;

    private function setupCard(): void
    {
        $this->actor = User::factory()->create();
        $this->actingAs($this->actor);

        $this->board = Board::create(['name' => 'B', 'created_by' => $this->actor->id]);
        $this->board->users()->attach($this->actor->id, ['role' => 'admin']);

        $column = Column::create(['board_id' => $this->board->id, 'name' => 'C', 'position' => 0]);
        $this->card = Card::create(['column_id' => $column->id, 'title' => 'T', 'position' => 0]);
    }

    private function attach(string $name = 'relatorio.pdf'): void
    {
        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->set('newCardAttachment', UploadedFile::fake()->create($name, 10, 'application/pdf'))
            ->call('uploadAttachment');
    }

    public function test_notifica_os_vinculados_como_desenvolvedor_e_testador(): void
    {
        $this->setupCard();

        $developer = User::factory()->create();
        $tester = User::factory()->create();
        $this->card->assignees()->attach($developer->id, ['role' => 'developer']);
        $this->card->testers()->attach($tester->id, ['role' => 'tester']);

        Notification::fake();
        Storage::fake('local');

        $this->attach();

        Notification::assertSentTo($developer, AttachmentAdded::class);
        Notification::assertSentTo($tester, AttachmentAdded::class);
    }

    public function test_nao_notifica_quem_anexou(): void
    {
        $this->setupCard();

        $other = User::factory()->create();
        $this->card->assignees()->attach([$this->actor->id, $other->id], ['role' => 'developer']);

        Notification::fake();
        Storage::fake('local');

        $this->attach();

        Notification::assertNotSentTo($this->actor, AttachmentAdded::class);
        Notification::assertSentTo($other, AttachmentAdded::class);
    }

    public function test_nao_notifica_quem_nao_esta_no_cartao(): void
    {
        $this->setupCard();

        $outsider = User::factory()->create();
        $this->board->users()->attach($outsider->id, ['role' => 'member']);

        Notification::fake();
        Storage::fake('local');

        $this->attach();

        Notification::assertNotSentTo($outsider, AttachmentAdded::class);
        Notification::assertCount(0);
    }

    public function test_quem_esta_nos_dois_papeis_recebe_uma_vez_so(): void
    {
        $this->setupCard();

        $both = User::factory()->create();
        $this->card->assignees()->attach($both->id, ['role' => 'developer']);
        $this->card->testers()->attach($both->id, ['role' => 'tester']);

        Notification::fake();
        Storage::fake('local');

        $this->attach();

        Notification::assertSentToTimes($both, AttachmentAdded::class, 1);
    }

    public function test_o_aviso_leva_o_nome_do_arquivo_e_a_categoria(): void
    {
        $this->setupCard();

        $developer = User::factory()->create();
        $this->card->assignees()->attach($developer->id, ['role' => 'developer']);

        Notification::fake();
        Storage::fake('local');

        $this->attach('planilha.xlsx');

        Notification::assertSentTo(
            $developer,
            AttachmentAdded::class,
            function (AttachmentAdded $notification) use ($developer) {
                $data = $notification->toArray($developer);

                return $data['category'] === 'attachment'
                    && $data['attachment_name'] === 'planilha.xlsx'
                    && $data['card_id'] === $this->card->id
                    && $data['actor_id'] === $this->actor->id;
            }
        );
    }
}
