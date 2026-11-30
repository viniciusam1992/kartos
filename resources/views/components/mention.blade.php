@props(['users' => []])
@php
    $mentionUsersJson = json_encode($users, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
@endphp

<div x-data="{
    users: {!! e($mentionUsersJson) !!},
    mentionOpen: false,
    mentionDropUp: false,
    mentionFiltered: [],
    mentionIndex: 0,
    queryStart: null,
    queryLength: 0,

    init() {
        const that = this;

        this.$el.addEventListener('input', (e) => {
            if (e.target && e.target.tagName === 'TEXTAREA') that.onInput();
        }, true);

        this.$el.addEventListener('keydown', (e) => {
            if (e.target && e.target.tagName !== 'TEXTAREA') return;
            if (!that.mentionOpen) return;
            that.onKeydown(e);
        }, true);

        document.addEventListener('pointerdown', (e) => {
            if (that.mentionOpen && !that.$el.contains(e.target)) that.mentionOpen = false;
        });

        this.$el.addEventListener('mousedown', (e) => {
            const btn = e.target.closest('[data-mention-index]');
            if (!btn || !that.mentionOpen) return;
            e.preventDefault();
            const user = that.mentionFiltered[Number(btn.dataset.mentionIndex)];
            if (user) that.select(user);
        });

        this.$el.addEventListener('mouseover', (e) => {
            const btn = e.target.closest('[data-mention-index]');
            if (btn && that.mentionOpen) that.mentionIndex = Number(btn.dataset.mentionIndex);
        });

        /* Rolar o modal muda o espaco disponivel, entao a escolha de subir ou
           descer precisa ser refeita. */
        this.$el.closest('.modal-scroll')?.addEventListener('scroll', () => {
            if (that.mentionOpen) that.placePanel();
        }, { passive: true });
    },

    field() {
        return this.$el.querySelector('textarea');
    },

    onInput() {
        const target = this.field();
        if (!target) {
            this.mentionOpen = false;
            return;
        }

        const value = target.value;
        const position = target.selectionStart ?? value.length;
        const before = value.slice(0, position);

        const match = before.match(/@([\p{L}\p{N}_'.\-\s]*)$/u);
        if (!match || match.index === undefined) {
            this.mentionOpen = false;
            return;
        }

        const atPosition = match.index;
        const previous = atPosition === 0 ? '' : value[atPosition - 1];
        if (/[\p{L}\p{N}_]/u.test(previous)) {
            this.mentionOpen = false;
            return;
        }

        const query = match[1].replace(/\s+$/u, '');
        if (query !== ''
            && ![...query].every((ch) => /[\p{L}\p{N}_'.\-\s]/u.test(ch))) {
            this.mentionOpen = false;
            return;
        }

        const normalized = query.toLocaleLowerCase('pt-BR');
        this.queryStart = atPosition;
        this.queryLength = 1 + match[1].length;
        this.mentionFiltered = this.users.filter((u) =>
            u.name.toLocaleLowerCase('pt-BR').includes(normalized)
        );

        if (this.mentionFiltered.length === 0) {
            this.mentionOpen = false;
            return;
        }

        this.mentionIndex = 0;
        this.placePanel();
        this.mentionOpen = true;
    },

    /* O painel nunca passa de 208px (max-h-52), entao subir ou descer tem que
       ser decidido contra esse teto, e nao contra a altura natural da lista:
       com @ sozinho a lista traz todo mundo e media muito, o que media cabe
       acima numa linha onde nao cabe. Sem aspas, que cortariam o x-data. */
    placePanel() {
        const panel = this.$refs.panel;
        const field = this.field();

        if (!panel || !field) {
            this.mentionDropUp = false;

            return;
        }

        const gap = 8;
        const cap = 208;
        const box = field.getBoundingClientRect();
        const above = box.top;
        const below = window.innerHeight - box.bottom;

        this.mentionDropUp = above >= Math.min(cap + gap, above + below);

        const available = this.mentionDropUp ? above - gap : below - gap;
        panel.style.maxHeight = Math.max(96, Math.min(cap, available)) + 'px';
    },

    onKeydown(e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            e.stopPropagation();
            const length = this.mentionFiltered.length;
            this.mentionIndex = (this.mentionIndex + (e.key === 'ArrowDown' ? 1 : -1) + length) % length;
            this.$nextTick(() => this.scrollToHighlight());
        } else if (e.key === 'Enter' || e.key === 'Tab') {
            e.preventDefault();
            e.stopPropagation();
            const user = this.mentionFiltered[this.mentionIndex];
            if (user) this.select(user);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            this.mentionOpen = false;
        }
    },

    scrollToHighlight() {
        const el = this.$el.querySelector('[data-mention-index=' + this.mentionIndex + ']');
        if (el) el.scrollIntoView({ block: 'nearest' });
    },

    select(user) {
        const target = this.field();
        if (!target || !user) return;

        const value = target.value;
        const start = this.queryStart ?? 0;
        const end = start + this.queryLength;
        const before = value.slice(0, start);
        const after = value.slice(end);
        const insertion = '@' + user.name;
        const spacer = /^\s|^$/.test(after) ? '' : ' ';

        const next = before + insertion + spacer + after;
        const position = (before + insertion + spacer).length;

        target.value = next;
        target.setSelectionRange(position, position);
        target.dispatchEvent(new Event('input', { bubbles: true }));
        target.focus();

        this.mentionOpen = false;
    },
}" class="relative">
    {{ $slot }}

    <div x-ref="panel"
         x-show="mentionOpen && mentionFiltered.length > 0"
         x-cloak
         x-transition.opacity.duration.100ms
         :class="mentionDropUp
             ? 'absolute inset-x-0 bottom-full z-30 mb-1'
             : 'absolute inset-x-0 top-full z-30 mt-1'"
         class="max-h-52 overflow-y-auto rounded-xl border border-slate-200 bg-kanban-surface py-1 shadow-lg">
        <template x-for="(user, i) in mentionFiltered" :key="user.id">
            <button type="button"
                    :data-mention-index="i"
                    :class="i === mentionIndex
                        ? 'bg-kanban-primary-light text-kanban-primary-dark dark:!text-white'
                        : 'text-slate-700'"
                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm transition dark:hover:!text-white">
                <span class="min-w-0 truncate font-medium" x-text="'@' + user.name"></span>
            </button>
        </template>
    </div>
</div>