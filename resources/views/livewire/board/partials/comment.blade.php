@php
    /** @var array $comment Comentario (raiz ou resposta) no formato de Show::commentPayload(). */
    $isReply = $isReply ?? false;
    $isEditing = $editingCommentId === $comment['id'];
    $isReplying = $replyingToCommentId === $comment['id'];
@endphp
<div @class([
    'min-w-0 rounded-xl border border-slate-200 p-3 transition',
    'bg-slate-100/70 hover:bg-slate-100' => ! $isReply,
    'mt-2 bg-slate-50' => $isReply,
])>
    <div class="flex gap-3">
        <x-avatar :name="$comment['author_name']" :src="$comment['author_avatar'] ?? ''" size="h-8 w-8" text-size="text-xs" variant="dark" />
        <div class="min-w-0 flex-1">
            <div class="flex flex-col gap-0.5 sm:flex-row sm:items-baseline sm:justify-between sm:gap-2">
                <p class="text-sm font-semibold text-slate-800">{{ $comment['author_name'] }}</p>
                <span class="text-xs text-slate-400 sm:shrink-0" title="{{ $comment['created_at'] }}">
                    @if ($comment['edited_at'])
                        <span class="text-slate-300" title="{{ __('app.board.edited_at') }} {{ $comment['edited_at'] }}">({{ __('app.board.edited') }})</span>
                    @endif
                    <span class="text-slate-300">({{ $comment['created_at_relative'] }})</span>
                    <span>{{ $comment['created_at'] }}</span>
                </span>
            </div>

            @if ($isEditing)
                <div class="mt-1" x-data="{ remaining: {{ 10000 - mb_strlen($editingCommentBody ?? '') }} }">
                    <x-mention :users="$boardMemberOptions">
                        <textarea wire:model="editingCommentBody" rows="3" maxlength="10000"
                                  @input="remaining = 10000 - [...$event.target.value].length"
                                  @keydown.ctrl.enter.prevent="if ($wire.editingCommentBody.trim()) $wire.updateComment({{ $comment['id'] }})"
                                  class="input @error('editingCommentBody') input-error @enderror"
                                  placeholder="{{ __('app.board.comment_hint') }}"></textarea>
                    </x-mention>
                    @error('editingCommentBody') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2">
                        <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                            <x-markdown-help />
                            <span class="text-xs font-medium text-slate-400" x-text="remaining.toLocaleString(@js(str_replace('_', '-', app()->getLocale()))) + ' {{ __('app.board.chars_left') }}'"></span>
                        </div>
                        <div class="ml-auto flex min-w-0 max-w-full flex-wrap items-center gap-2">
                            <button type="button" wire:click="cancelEditComment"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-slate-100">
                                {{ __('app.board.cancel') }}
                            </button>
                            <button type="button" wire:click="updateComment({{ $comment['id'] }})"
                                    class="inline-flex items-center gap-1 rounded-lg bg-kanban-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90">
                                <i data-lucide="check" class="size-3.5"></i> {{ __('app.board.comment_save') }}
                            </button>
                        </div>
                    </div>
                </div>
            @else
                <div class="comment-body markdown-body text-sm mt-1 max-w-none" x-data="markdownBlock(@js($comment['body']))" x-html="html"></div>
            @endif

            <div class="mt-2 flex flex-wrap items-center gap-1">
                <div class="flex flex-wrap items-center gap-1">
                    @foreach ($comment['reactions'] as $reaction)
                        <button type="button"
                                wire:click="reactToComment({{ $comment['id'] }}, '{{ $reaction['emoji'] }}')"
                                class="reaction-chip {{ $reaction['reacted'] ? 'reaction-chip-active' : '' }}"
                                title="{{ implode(', ', $reaction['names']) }}">
                            <span>{{ $reaction['emoji'] }}</span>
                            <span class="text-[0.65rem] font-semibold">{{ $reaction['count'] }}</span>
                        </button>
                    @endforeach

                    @if (! $isEditing)
                        <div class="relative" x-data="floatMenu" @click.outside="close(false)">
                            <button type="button" x-ref="anchor" @click="toggle()"
                                    class="reaction-add"
                                    aria-label="{{ __('app.board.reaction_add') }}"
                                    aria-haspopup="menu"
                                    :aria-expanded="open.toString()">
                                <i data-lucide="smile-plus" class="size-3.5"></i>
                            </button>
                            <div x-show="open" x-cloak x-ref="panel"
                                 wire:ignore.self
                                 x-transition.opacity.duration.100ms
                                 class="flex w-max max-w-[17rem] flex-wrap gap-0.5 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
                                @foreach ($this->reactionOptions as $emoji)
                                    <button type="button"
                                            wire:click="reactToComment({{ $comment['id'] }}, '{{ $emoji }}')"
                                            @click="close()"
                                            class="reaction-pick"
                                            title="{{ $emoji }}">{{ $emoji }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Ações à direita: quando a linha quebra, ml-auto as mantém alinhadas. --}}
                <div class="ml-auto flex flex-wrap items-center gap-3">
                    @if (! $editingCardLocked && ! $isEditing && ! $isReplying && ! $isReply)
                        <button type="button" wire:click="startReply({{ $comment['id'] }})"
                                class="inline-flex items-center gap-1 text-xs font-medium text-slate-400 transition hover:text-kanban-primary">
                            <i data-lucide="corner-up-left" class="size-3.5"></i> {{ __('app.board.comment_reply') }}
                        </button>
                    @endif
                    @if ($comment['can_edit'] && ! $isEditing)
                        <button type="button" wire:click="startEditComment({{ $comment['id'] }})"
                                class="inline-flex items-center gap-1 text-xs font-medium text-slate-400 transition hover:text-kanban-primary">
                            <i data-lucide="pencil" class="size-3.5"></i> {{ __('app.board.comment_edit') }}
                        </button>
                    @endif
                    @if ($comment['can_delete'])
                        <button type="button" x-data
                                @click="$confirm('{{ js_quote(__('app.board.comment_delete_confirm')) }}').then(ok => ok && $wire.deleteComment({{ $comment['id'] }}))"
                                class="inline-flex items-center gap-1 text-xs font-medium text-slate-400 transition hover:text-red-600">
                            <i data-lucide="trash-2" class="size-3.5"></i> {{ __('app.board.comment_delete') }}
                        </button>
                    @endif
                </div>
            </div>

            @if ($isReplying)
                <div class="mt-2" x-data="{ remaining: 10000 }" x-init="$nextTick(() => $el.querySelector('textarea')?.focus())">
                    <x-mention :users="$boardMemberOptions">
                        <textarea wire:model="replyComment" rows="2" maxlength="10000"
                                  @input="remaining = 10000 - [...$event.target.value].length"
                                  class="input @error('replyComment') input-error @enderror"
                                  placeholder="{{ __('app.board.comment_reply_hint', ['name' => $comment['author_name']]) }}"
                                  @keydown.ctrl.enter.prevent="if ($wire.replyComment.trim()) $wire.addReply()"
                                  @keydown.escape="$wire.cancelReply()"></textarea>
                    </x-mention>
                    @error('replyComment') <p class="mt-1 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2">
                        <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                            <x-markdown-help />
                            <span class="text-xs font-medium text-slate-400" x-text="remaining.toLocaleString(@js(str_replace('_', '-', app()->getLocale()))) + ' {{ __('app.board.chars_left') }}'"></span>
                        </div>
                        <div class="ml-auto flex min-w-0 max-w-full flex-wrap items-center gap-2">
                            <button type="button" wire:click="cancelReply"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-slate-100">
                                {{ __('app.board.cancel') }}
                            </button>
                            <button type="button" wire:click="addReply"
                                    wire:loading.attr="disabled"
                                    wire:target="addReply"
                                    class="inline-flex items-center gap-1 rounded-lg bg-kanban-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90">
                                <i data-lucide="corner-up-left" class="size-3.5"></i> {{ __('app.board.comment_reply') }}
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            @if (! empty($comment['replies']))
                <div class="mt-2 border-l-2 border-slate-200 pl-3">
                    @foreach ($comment['replies'] as $reply)
                        @include('livewire.board.partials.comment', ['comment' => $reply, 'isReply' => true])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
