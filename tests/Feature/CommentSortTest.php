<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CommentSortTest extends TestCase
{
    use RefreshDatabase;

    public function test_botao_alterna_ordem_dos_comentarios_sem_mudar_as_respostas(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $board = Board::create(['name' => 'B', 'created_by' => $user->id]);
        $board->users()->attach($user->id, ['role' => 'admin']);
        $column = Column::create(['board_id' => $board->id, 'name' => 'C', 'position' => 0]);
        $card = Card::create(['column_id' => $column->id, 'title' => 'T', 'position' => 0]);

        $old = $this->comment($card, $user->id, 'antigo');
        $middle = $this->comment($card, $user->id, 'meio');
        $new = $this->comment($card, $user->id, 'recente');
        $this->createdAt($old->id, 3);
        $this->createdAt($middle->id, 2);
        $this->createdAt($new->id, 1);

        $replyOld = $this->comment($card, $user->id, 'resposta 1', $old->id);
        $replyNew = $this->comment($card, $user->id, 'resposta 2', $old->id);
        $this->createdAt($replyOld->id, 3);
        $this->createdAt($replyNew->id, 2);

        $component = Livewire::test(Show::class, ['board' => $board])
            ->call('openEditCard', $card->id);

        $this->assertSame(['recente', 'meio', 'antigo'], array_column($component->get('cardComments'), 'body'));

        $component->call('toggleCommentsOrder');

        $comments = $component->get('cardComments');
        $this->assertSame(['antigo', 'meio', 'recente'], array_column($comments, 'body'));
        $this->assertSame(['resposta 1', 'resposta 2'], array_column($comments[0]['replies'], 'body'));
    }

    private function comment(Card $card, int $userId, string $body, ?int $parentId = null)
    {
        return $card->comments()->create([
            'user_id' => $userId,
            'parent_id' => $parentId,
            'body' => $body,
        ]);
    }

    private function createdAt(int $id, int $daysAgo): void
    {
        DB::table('card_comments')->where('id', $id)->update([
            'created_at' => now()->subDays($daysAgo),
            'updated_at' => now()->subDays($daysAgo),
        ]);
    }
}
