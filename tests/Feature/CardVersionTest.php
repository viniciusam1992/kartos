<?php

namespace Tests\Feature;

use App\Livewire\Board\Show;
use App\Models\Board;
use App\Models\Card;
use App\Models\CardActionLog;
use App\Models\Column;
use App\Models\User;
use App\Notifications\CardAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CardVersionTest extends TestCase
{
    use RefreshDatabase;

    private function board(): array
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();

        $board = Board::create(['name' => 'Version Board']);
        $board->users()->attach($admin->id, ['role' => 'admin']);
        $board->users()->attach($member->id, ['role' => 'member']);

        $column = Column::create(['board_id' => $board->id, 'name' => 'Backlog', 'position' => 0]);

        $done = Card::create(['column_id' => $column->id, 'title' => 'Concluida', 'position' => 0, 'is_done' => true, 'done_at' => now()]);
        $open = Card::create(['column_id' => $column->id, 'title' => 'Aberta', 'position' => 1]);

        return [$board, $admin, $member, $column, $done, $open];
    }

    public function test_admin_can_create_version_with_completed_task(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateVersion', $column->id)
            ->assertSet('versionColumnId', $column->id)
            ->set('versionTitle', 'v1.0')
            ->set('versionTaskIds', [$done->id])
            ->set('versionChecklist', [['id' => 'a', 'title' => 'Item', 'is_done' => false]])
            ->call('saveVersion')
            ->assertHasNoErrors();

        $version = Card::where('title', 'v1.0')->first();
        $this->assertNotNull($version);
        $this->assertTrue($version->is_version);
        $this->assertTrue($version->versionTasks()->where('cards.id', $done->id)->exists());
        $this->assertSame('Item', $version->checklistItems()->first()->title);
    }

    public function test_create_version_modal_is_editable_for_admin(): void
    {
        [$board, $admin, , $column] = $this->board();

        $html = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateVersion', $column->id)
            ->html();

        // Sem versao aberta o formulario de criacao precisa continuar editavel.
        $this->assertStringNotContainsString('lg:overflow-y-auto" inert', $html);
        $this->assertStringContainsString(__('app.board.version_manage_tasks'), $html);
    }

    public function test_version_modal_only_carries_its_own_fields(): void
    {
        [$board, $admin, , $column] = $this->board();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateVersion', $column->id)
            ->set('versionTitle', 'v2.0')
            ->set('versionDate', '2026-11-01')
            ->set('versionAssignees', [$admin->id])
            ->call('saveVersion')
            ->assertHasNoErrors();

        $version = Card::where('title', 'v2.0')->first();

        $this->assertSame('2026-11-01', $version->due_date->toDateString());
        $this->assertTrue($version->assignees()->where('users.id', $admin->id)->exists());
        // Campos fora do modal de versao ficam vazios.
        $this->assertNull($version->branch);
        $this->assertNull($version->system_id);
        $this->assertNull($version->priority_id);
        $this->assertNull($version->type_id);
        $this->assertSame(0, $version->testers()->count());
    }

    public function test_editing_a_version_opens_the_version_modal(): void
    {
        [$board, $admin, , $column] = $this->board();

        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v3.0',
            'position' => 2,
            'is_version' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditCard', $version->id)
            // O card modal nao deve abrir para uma versao.
            ->assertSet('editingCardId', null)
            ->assertSet('editingVersionId', $version->id)
            ->set('versionTitle', 'v3.1')
            ->call('saveVersion')
            ->assertHasNoErrors();

        $this->assertSame('v3.1', $version->fresh()->title);
    }

    public function test_save_version_accepts_tasks_as_argument_and_can_clear_them(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        // O picker manda os ids como argumento da action (nao por propriedade).
        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateVersion', $column->id)
            ->set('versionTitle', 'v6.0')
            ->call('saveVersion', [$done->id])
            ->assertHasNoErrors();

        $version = Card::where('title', 'v6.0')->first();
        $this->assertTrue($version->versionTasks()->where('cards.id', $done->id)->exists());

        // Array vazio tem que limpar, nao ser ignorado como "sem argumento".
        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->call('saveVersion', [])
            ->assertHasNoErrors();

        $this->assertSame(0, $version->fresh()->versionTasks()->count());
    }

    public function test_version_task_options_exclude_the_edited_version_and_other_boards(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $other = Board::create(['name' => 'Outro']);
        $otherColumn = Column::create(['board_id' => $other->id, 'name' => 'Feito', 'position' => 0]);
        Card::create(['column_id' => $otherColumn->id, 'title' => 'De outro quadro', 'position' => 0, 'is_done' => true, 'done_at' => now()]);

        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v5.0',
            'position' => 4,
            'is_version' => true,
            'is_done' => true,
            'done_at' => now(),
        ]);

        $component = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateVersion', $column->id)
            ->instance();

        $titles = $component->versionTaskOptions->pluck('title');

        $this->assertTrue($titles->contains($done->title));
        $this->assertFalse($titles->contains($version->title));
        $this->assertFalse($titles->contains('De outro quadro'));

        // Ao editar a propria versao ela sai da lista; as tarefas seguem.
        $editing = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->instance();

        $this->assertFalse($editing->versionTaskOptions->pluck('title')->contains($version->title));
    }

    public function test_tarefa_ja_vinculada_a_outra_versao_sai_do_seletor_e_nao_e_vinculada(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $outra = Card::create(['column_id' => $column->id, 'title' => 'Outra concluida', 'position' => 2, 'is_done' => true, 'done_at' => now()]);

        $primeira = Card::create([
            'column_id' => $column->id,
            'title' => 'v7.0',
            'position' => 7,
            'is_version' => true,
        ]);
        $primeira->versionTasks()->attach($done->id);

        $segunda = Card::create([
            'column_id' => $column->id,
            'title' => 'v8.0',
            'position' => 8,
            'is_version' => true,
        ]);

        // Some da lista de escolha, mas as da propria versao continuam nela.
        $component = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $segunda->id)
            ->instance();

        $this->assertNotContains($done->id, $component->versionTaskOptions->pluck('id')->all());

        $primeiraEmEdicao = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $primeira->id)
            ->instance();

        $this->assertContains($done->id, $primeiraEmEdicao->versionTaskOptions->pluck('id')->all());

        // Mesmo vindo do cliente, o vinculo repetido e descartado.
        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $segunda->id)
            ->call('saveVersionTasks', [$done->id, $outra->id]);

        $this->assertSame([$outra->id], $segunda->versionTasks()->pluck('cards.id')->all());
        $this->assertSame([$done->id], $primeira->versionTasks()->pluck('cards.id')->all());
    }

    public function test_criar_versao_nao_aceita_tarefa_de_outra_versao(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $existente = Card::create([
            'column_id' => $column->id,
            'title' => 'v12.0',
            'position' => 12,
            'is_version' => true,
        ]);
        $existente->versionTasks()->attach($done->id);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openCreateVersion', $column->id)
            ->set('versionTitle', 'v13.0')
            ->set('versionTaskIds', [$done->id])
            ->call('saveVersion')
            ->assertHasNoErrors();

        $nova = Card::where('title', 'v13.0')->first();

        $this->assertSame([], $nova->versionTasks()->pluck('cards.id')->all());
        $this->assertSame([$done->id], $existente->versionTasks()->pluck('cards.id')->all());
    }

    public function test_autosave_do_titulo_nao_mexe_nas_tarefas_da_versao(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v14.0',
            'position' => 14,
            'is_version' => true,
        ]);
        $version->versionTasks()->attach($done->id);

        $outra = Card::create(['column_id' => $column->id, 'title' => 'Outra concluida', 'position' => 2, 'is_done' => true, 'done_at' => now()]);

        $component = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id);

        // Enquanto o modal estava aberto, outra pessoa vinculou uma tarefa.
        $version->versionTasks()->attach($outra->id);

        $component->set('versionTitle', 'v14.1');

        $this->assertSame(
            [$done->id, $outra->id],
            $version->versionTasks()->orderBy('cards.id')->pluck('cards.id')->all()
        );
    }

    public function test_version_checklist_items_can_be_toggled_edited_and_reordered(): void
    {
        [$board, $admin, , $column] = $this->board();

        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v7.0',
            'position' => 3,
            'is_version' => true,
        ]);

        $first = $version->checklistItems()->create(['title' => 'item 1', 'position' => 0]);
        $second = $version->checklistItems()->create(['title' => 'item 2', 'position' => 1]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->call('toggleVersionChecklistItem', (string) $first->id)
            ->call('startEditVersionChecklistItem', (string) $first->id)
            ->set('editingVersionChecklistItemBody', 'renomeado')
            ->call('updateVersionChecklistItem')
            ->call('moveVersionChecklistItem', (string) $second->id, -1)
            ->call('saveVersion')
            ->assertHasNoErrors();

        $items = $version->fresh()->checklistItems()->orderBy('position')->get();

        $this->assertSame([$second->id, $first->id], $items->pluck('id')->all());
        $this->assertSame('renomeado', $items->firstWhere('id', $first->id)->title);
        $this->assertTrue($items->firstWhere('id', $first->id)->is_done);
    }

    public function test_open_edit_card_still_opens_the_card_modal_for_tasks(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditCard', $done->id)
            ->assertSet('editingCardId', $done->id)
            ->assertSet('editingVersionId', null);
    }

    public function test_version_rejects_open_task(): void
    {
        [$board, $admin, , $column, , $open] = $this->board();

        try {
            Livewire::actingAs($admin)
                ->test(Show::class, ['board' => $board])
                ->call('openCreateVersion', $column->id)
                ->set('versionTitle', 'v9.9')
                ->set('versionTaskIds', [$open->id])
                ->call('saveVersion');
            $this->fail('Tarefa aberta nao deveria compor a versao.');
        } catch (\Throwable $e) {
            $this->assertNull(Card::where('title', 'v9.9')->first());
        }
    }

    public function test_only_board_admin_can_manage_versions(): void
    {
        [$board, $admin, $member, $column] = $this->board();

        $this->assertTrue($board->isAdmin($admin));
        $this->assertFalse($board->isAdmin($member));

        try {
            Livewire::actingAs($member)
                ->test(Show::class, ['board' => $board])
                ->call('openCreateVersion', $column->id);
            $this->fail('Membro comum nao deveria poder criar versao.');
        } catch (\Throwable $e) {
            $this->assertSame(0, Card::where('is_version', true)->count());
        }
    }

    public function test_version_field_changes_are_logged(): void
    {
        [$board, $admin, $member, $column] = $this->board();
        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v9.0',
            'position' => 3,
            'is_version' => true,
            'description' => 'Antes',
        ]);
        $version->assignees()->attach($member->id, ['role' => 'developer']);

        $component = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->set('versionAssignees', [$admin->id])
            ->set('versionDate', '2026-12-01')
            ->set('versionChecklist', [['id' => 'temp', 'title' => 'Item', 'is_done' => false]])
            ->set('versionDescription', 'Depois');

        $logs = CardActionLog::where('card_id', $version->id)->get();

        foreach ([
            ['field_changed', ['field' => 'description', 'from' => 'Antes', 'to' => 'Depois']],
            ['date_changed', ['field' => 'version_date', 'from' => null, 'to' => '2026-12-01']],
            ['people_changed', ['change' => 'developer_removed', 'names' => $member->name]],
            ['people_changed', ['change' => 'developer_added', 'names' => $admin->name]],
            ['checklist_changed', ['change' => 'checklist_added', 'name' => 'Item']],
        ] as [$action, $meta]) {
            $this->assertTrue($logs->contains(
                fn (CardActionLog $log) => $log->action === $action && $log->meta === $meta
            ), json_encode([$action, $meta]));
        }

        $component->update(calls: [[
            'method' => 'openCardLog',
            'params' => [$version->id],
            'path' => '',
            'metadata' => ['island' => ['name' => 'logModal', 'mode' => 'morph']],
        ]]);
        $fragment = implode('', $component->effects['islandFragments'] ?? []);

        $this->assertStringContainsString('definiu Data da Versão como 01/12/2026', $fragment);
    }

    public function test_editing_a_version_saves_by_itself(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v9.0',
            'position' => 3,
            'is_version' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->set('versionTitle', 'v9.1')
            ->set('versionDescription', 'Notas da versao')
            ->set('versionChecklist', [['id' => 'temp', 'title' => 'Item novo', 'is_done' => false]])
            ->call('saveVersionTasks', [$done->id])
            ->assertDispatched('version-autosaved');

        $version->refresh();

        $this->assertSame('v9.1', $version->title);
        $this->assertSame('Notas da versao', $version->description);
        $this->assertSame('Item novo', $version->checklistItems()->value('title'));
        $this->assertTrue($version->versionTasks()->where('cards.id', $done->id)->exists());
    }

    public function test_version_can_be_moved_and_copied_inside_the_board(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $target = Column::create(['board_id' => $board->id, 'name' => 'Em andamento', 'position' => 1]);

        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v10.0',
            'position' => 3,
            'is_version' => true,
        ]);

        $version->versionTasks()->attach($done->id);
        $version->checklistItems()->create(['title' => 'Item', 'position' => 0]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->set('moveTargetColumnId', $target->id)
            ->call('moveVersion', $version->id)
            ->assertDispatched('toast');

        $this->assertSame($target->id, $version->fresh()->column_id);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->set('moveTargetColumnId', $column->id)
            ->call('copyVersion', $version->id)
            ->assertDispatched('toast');

        $copy = Card::where('is_version', true)->where('id', '!=', $version->id)->first();

        $this->assertNotNull($copy);
        $this->assertSame($column->id, $copy->column_id);
        $this->assertSame('v10.0', $copy->title);
        $this->assertSame('Item', $copy->checklistItems()->value('title'));
        // Cada tarefa pertence a uma unica versao: a copia nao leva as tarefas.
        $this->assertFalse($copy->versionTasks()->where('cards.id', $done->id)->exists());
        $this->assertTrue($version->versionTasks()->where('cards.id', $done->id)->exists());
    }

    public function test_archiving_or_deleting_a_version_closes_its_modal(): void
    {
        [$board, $admin, , $column] = $this->board();

        $archived = Card::create(['column_id' => $column->id, 'title' => 'v11.0', 'position' => 3, 'is_version' => true]);
        $deleted = Card::create(['column_id' => $column->id, 'title' => 'v12.0', 'position' => 4, 'is_version' => true]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $archived->id)
            ->call('archiveCard', $archived->id)
            ->assertSet('editingVersionId', null)
            ->assertDispatched('toast', message: __('app.board.version_archived'));

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $deleted->id)
            ->call('deleteCard', $deleted->id)
            ->assertSet('editingVersionId', null)
            ->assertDispatched('toast', message: __('app.board.version_deleted'));
    }

    public function test_admin_can_archive_and_restore_version(): void
    {
        [$board, $admin, , $column] = $this->board();

        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v4.0',
            'position' => 3,
            'is_version' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('archiveCard', $version->id);

        $this->assertNotNull($version->fresh()->archived_at);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openArchivedVersions')
            ->assertViewHas('archivedVersions', fn ($rows) => collect($rows)->contains('id', $version->id))
            ->call('unarchiveVersion', $version->id);

        $this->assertNull($version->fresh()->archived_at);
    }

    /**
     * A versao arquivada abre no mesmo modal, mas so para leitura: nenhum
     * campo nem a lista de tarefas pode gravar.
     */
    public function test_version_arquivada_abre_somente_para_visualizacao(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v13.0',
            'position' => 3,
            'is_version' => true,
            'archived_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openArchivedVersions')
            ->assertViewHas('archivedVersions', fn ($rows) => collect($rows)->contains('id', $version->id))
            ->call('openEditVersion', $version->id)
            ->assertSet('editingVersionId', $version->id)
            ->assertViewHas('editingVersionLocked', true)
            ->set('versionTitle', 'mudou')
            ->call('saveVersionTasks', [$done->id]);

        $this->assertSame('v13.0', $version->fresh()->title);
        $this->assertSame(0, $version->versionTasks()->count());
    }

    /**
     * Cartao arquivado nao sai do board, entao nao pode aparecer no seletor de
     * tarefas da versao: antes ele entrava, gravava e sumia ao reabrir o modal.
     */
    public function test_picker_nao_oferece_tarefa_arquivada(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $version = Card::create(['column_id' => $column->id, 'title' => 'v6.0', 'position' => 6, 'is_version' => true]);

        $done->update(['archived_at' => now()]);

        $component = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id);

        $this->assertNotContains($done->id, $component->instance()->versionTaskOptions->pluck('id')->all());

        try {
            $component->call('saveVersionTasks', [$done->id]);
        } catch (\Throwable) {
            // recusado com 403 no servidor
        }

        $this->assertSame([], $version->versionTasks()->pluck('cards.id')->all());
    }

    /**
     * Versao arquivada tem lista propria; aparecer em "Tarefas arquivadas"
     * abria o modal de versao por um caminho que nao o renderiza.
     */
    public function test_versao_arquivada_nao_aparece_nas_tarefas_arquivadas(): void
    {
        [$board, $admin, , $column] = $this->board();

        $version = Card::create(['column_id' => $column->id, 'title' => 'v14.0', 'position' => 5, 'is_version' => true, 'archived_at' => now()]);
        $task = Card::create(['column_id' => $column->id, 'title' => 'Tarefa arquivada', 'position' => 6, 'archived_at' => now()]);

        $component = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openArchivedCards');

        $ids = collect($component->get('archivedCards'))->pluck('id')->all();

        $this->assertContains($task->id, $ids);
        $this->assertNotContains($version->id, $ids);
    }

    public function test_criar_versao_depois_de_editar_vem_com_formulario_limpo(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $version = Card::create([
            'column_id' => $column->id,
            'title' => 'v9.0',
            'description' => 'descricao antiga',
            'due_date' => '2026-12-01',
            'position' => 9,
            'is_version' => true,
        ]);
        $version->assignees()->attach($admin->id, ['role' => 'developer']);
        $version->versionTasks()->attach($done->id);

        // Monta pela URL do cartao, como acontece ao atualizar a pagina com o
        // modal aberto.
        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board, 'card' => $version])
            ->assertSet('editingVersionId', $version->id)
            ->assertSet('versionTitle', 'v9.0')
            ->set('editingVersionChecklistItemId', 99)
            ->set('editingVersionChecklistItemBody', 'item em edicao')
            ->set('showMovePanel', true)
            ->call('openCreateVersion', $column->id)
            ->assertSet('editingVersionId', null)
            ->assertSet('versionColumnId', $column->id)
            ->assertSet('versionTitle', '')
            ->assertSet('versionDescription', '')
            ->assertSet('versionDate', null)
            ->assertSet('versionAssignees', [])
            ->assertSet('versionChecklist', [])
            ->assertSet('versionTaskIds', [])
            ->assertSet('editingVersionChecklistItemId', null)
            ->assertSet('editingVersionChecklistItemBody', '')
            ->assertSet('showMovePanel', false);
    }

    public function test_tarefas_escolhidas_continuam_marcadas_ao_reabrir(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $version = Card::create(['column_id' => $column->id, 'title' => 'v5.0', 'position' => 5, 'is_version' => true]);

        $component = Livewire::actingAs($admin)->test(Show::class, ['board' => $board]);

        $component->call('openEditVersion', $version->id)
            ->call('saveVersionTasks', [$done->id])
            ->assertSet('versionTaskIds', [$done->id])
            ->call('closeVersionModal')
            ->call('openEditVersion', $version->id)
            ->assertSet('versionTaskIds', [$done->id]);
    }

    public function test_abrir_versao_limpa_vinculo_reaberto_e_permite_remover(): void
    {
        [$board, $admin, , $column, $reaberta] = $this->board();

        $outra = Card::create([
            'column_id' => $column->id,
            'title' => 'Outra concluida',
            'position' => 10,
            'is_done' => true,
            'done_at' => now(),
        ]);

        $version = Card::create(['column_id' => $column->id, 'title' => 'v8.1', 'position' => 11, 'is_version' => true]);
        $version->versionTasks()->sync([$reaberta->id, $outra->id]);

        // A tarefa foi reaberta depois de entrar na versao.
        $reaberta->update(['is_done' => false, 'done_at' => null]);

        $component = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->assertSet('versionTaskIds', [$outra->id]);

        $this->assertSame(
            [$outra->id],
            $version->versionTasks()->pluck('cards.id')->map(fn ($id) => (int) $id)->all()
        );

        $component->call('saveVersionTasks', [])->assertHasNoErrors();

        $this->assertSame([], $version->versionTasks()->pluck('cards.id')->all());
    }

    public function test_reabrir_tarefa_remove_vinculo_com_versao(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $version = Card::create(['column_id' => $column->id, 'title' => 'v8.2', 'position' => 12, 'is_version' => true]);
        $version->versionTasks()->sync([$done->id]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditCard', $done->id)
            ->assertViewHas('editingCardVersions', fn ($versions) => $versions === ['v8.2'])
            ->call('toggleCardDone', $done->id);

        $this->assertFalse($done->fresh()->is_done);
        $this->assertSame(0, $version->versionTasks()->count());
    }

    public function test_tarefa_arquivada_aparece_nas_vinculadas_mas_nao_nas_disponiveis(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $version = Card::create(['column_id' => $column->id, 'title' => 'v8.3', 'position' => 13, 'is_version' => true]);
        $version->versionTasks()->sync([$done->id]);

        $done->update(['archived_at' => now()]);

        $component = Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->assertSet('versionTaskIds', [$done->id]);

        $linked = collect($component->get('versionLinkedTasks'));

        $this->assertContains($done->id, $linked->pluck('id')->all());
        $this->assertTrue($linked->firstWhere('id', $done->id)['archived']);
        $this->assertNotContains($done->id, $component->instance()->versionTaskOptions->pluck('id')->all());
    }

    public function test_adicionar_tarefa_com_arquivada_vinculada_nao_da_403(): void
    {
        [$board, $admin, , $column, $done] = $this->board();

        $version = Card::create(['column_id' => $column->id, 'title' => 'v8.4', 'position' => 14, 'is_version' => true]);
        $version->versionTasks()->sync([$done->id]);

        $done->update(['archived_at' => now()]);

        $nova = Card::create([
            'column_id' => $column->id,
            'title' => 'Nova concluida',
            'position' => 15,
            'is_done' => true,
            'done_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->call('saveVersionTasks', [$done->id, $nova->id])
            ->assertHasNoErrors();

        $this->assertSame(
            [$done->id, $nova->id],
            $version->versionTasks()->withoutGlobalScope('active')->pluck('cards.id')->map(fn ($id) => (int) $id)->sort()->values()->all()
        );
    }

    public function test_historico_abre_no_modal_de_versao(): void
    {
        [$board, $admin, , $column] = $this->board();

        $version = Card::create(['column_id' => $column->id, 'title' => 'v7.0', 'position' => 7, 'is_version' => true]);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->call('openCardLog', $version->id)
            ->assertSet('showCardLogModal', true)
            ->assertSet('cardLogCardId', $version->id);
    }

    public function test_contadores_sobrevivem_ao_fechar_modal_de_versao(): void
    {
        [$board, $admin, , $column] = $this->board();

        $version = Card::create(['column_id' => $column->id, 'title' => 'v6.0', 'position' => 6, 'is_version' => true]);
        $version->comments()->create(['user_id' => $admin->id, 'body' => 'oi']);

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->call('closeVersionModal')
            ->call('$refresh')
            ->assertSet('board.columns.0.cards', fn ($cards) => $cards->firstWhere('id', $version->id)->comments_count === 1);
    }

    public function test_remover_responsavel_da_versao_notifica_como_responsavel(): void
    {
        [$board, $admin, $member, $column] = $this->board();

        $version = Card::create(['column_id' => $column->id, 'title' => 'v10.0', 'position' => 10, 'is_version' => true]);
        $version->assignees()->attach([$admin->id, $member->id], ['role' => 'developer']);

        Notification::fake();

        Livewire::actingAs($admin)
            ->test(Show::class, ['board' => $board])
            ->call('openEditVersion', $version->id)
            ->call('removeVersionAssignee', $member->id);

        Notification::assertSentTo($member, CardAssignment::class, function (CardAssignment $notification) {
            return $notification->role === 'responsible' && $notification->assigned === false;
        });
    }
}
