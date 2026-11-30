<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use App\Notifications\DescriptionChanged;
use App\Notifications\Mentioned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Vinculado ao cartao" = desenvolvedor ou testador (as duas roles do pivot
 * card_user). Quem edita nao recebe o proprio aviso, e quem foi citado agora
 * recebe so a mencao, nao o aviso generico em dobro.
 */
class DescriptionNotificationTest extends TestCase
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

    private function changeDescription(string $description): void
    {
        Livewire::test(Show::class, ['board' => $this->board])
            ->call('openEditCard', $this->card->id)
            ->set('cardDescription', $description);
    }

    public function test_notifica_os_vinculados_como_desenvolvedor_e_testador(): void
    {
        $this->setupCard();

        $developer = User::factory()->create();
        $tester = User::factory()->create();
        $this->card->assignees()->attach($developer->id, ['role' => 'developer']);
        $this->card->testers()->attach($tester->id, ['role' => 'tester']);

        Notification::fake();

        $this->changeDescription('novo texto');

        Notification::assertSentTo($developer, DescriptionChanged::class);
        Notification::assertSentTo($tester, DescriptionChanged::class);
    }

    public function test_nao_notifica_quem_editou(): void
    {
        $this->setupCard();

        $other = User::factory()->create();
        $this->card->assignees()->attach([$this->actor->id, $other->id], ['role' => 'developer']);

        Notification::fake();

        $this->changeDescription('novo texto');

        Notification::assertNotSentTo($this->actor, DescriptionChanged::class);
        Notification::assertSentTo($other, DescriptionChanged::class);
    }

    public function test_nao_notifica_quem_nao_esta_no_cartao(): void
    {
        $this->setupCard();

        $outsider = User::factory()->create();
        $this->board->users()->attach($outsider->id, ['role' => 'member']);

        Notification::fake();

        $this->changeDescription('novo texto');

        Notification::assertNotSentTo($outsider, DescriptionChanged::class);
        Notification::assertCount(0);
    }

    public function test_quem_foi_citado_recebe_so_a_mencao(): void
    {
        $this->setupCard();

        $mentioned = User::factory()->create(['name' => 'Zulmira']);
        $this->board->users()->attach($mentioned->id, ['role' => 'member']);
        $this->card->assignees()->attach($mentioned->id, ['role' => 'developer']);

        $other = User::factory()->create();
        $this->card->assignees()->attach($other->id, ['role' => 'developer']);

        Notification::fake();

        $this->changeDescription('fala @Zulmira');

        Notification::assertSentTo($mentioned, Mentioned::class);
        Notification::assertNotSentTo($mentioned, DescriptionChanged::class);
        Notification::assertSentTo($other, DescriptionChanged::class);
    }

    public function test_o_aviso_leva_a_categoria(): void
    {
        $this->setupCard();

        $developer = User::factory()->create();
        $this->card->assignees()->attach($developer->id, ['role' => 'developer']);

        Notification::fake();

        $this->changeDescription('novo texto');

        Notification::assertSentTo(
            $developer,
            DescriptionChanged::class,
            fn (DescriptionChanged $notification) => $notification->toArray($developer)['category'] === 'description'
                && $notification->toArray($developer)['card_id'] === $this->card->id
        );
    }
}
