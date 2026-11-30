<div x-data="{
    help: false,
    dropUp: false,

    init() {
        /* Os ancestrais do popover sao .modal-scroll, que tem overflow-y auto:
           um painel absolute e cortado por eles. So position fixed escapa. */
        window.addEventListener('scroll', () => { this.help = false; }, true);
        window.addEventListener('resize', () => { this.help = false; });
    },

    toggle() {
        this.help = !this.help;

        if (this.help) this.$nextTick(() => this.place());
    },

    place() {
        const box = this.$refs.btn.getBoundingClientRect();
        const panel = this.$refs.panel;
        const width = 288;
        const gap = 8;
        const cap = 420;
        const above = box.top;
        const below = window.innerHeight - box.bottom;

        this.dropUp = above >= Math.min(cap + gap, above + below);

        const available = (this.dropUp ? above : below) - gap;
        panel.style.maxHeight = Math.max(140, Math.min(cap, available)) + 'px';
        panel.style.left = Math.max(8, Math.min(box.right - width, window.innerWidth - width - 8)) + 'px';

        if (this.dropUp) {
            panel.style.top = 'auto';
            panel.style.bottom = (window.innerHeight - box.top + gap) + 'px';
        } else {
            panel.style.bottom = 'auto';
            panel.style.top = (box.bottom + gap) + 'px';
        }
    },
}" class="relative flex justify-end" @keydown.escape.window="help = false">
    <button type="button"
            x-ref="btn"
            @mousedown.prevent
            @click="toggle()"
            class="inline-flex items-center gap-1 text-xs font-medium text-slate-400 transition hover:text-kanban-primary"
            :aria-expanded="help ? 'true' : 'false'"
            aria-label="{{ __('app.board.markdown_help.label') }}">
        <i data-lucide="circle-help" class="size-3.5"></i>
        <span>{{ __('app.board.markdown_help.label') }}</span>
    </button>

    <div x-ref="panel"
         x-show="help"
         x-cloak
         @click.outside="help = false"
         x-transition.opacity.duration.100ms
         class="fixed z-50 w-72 overflow-y-auto rounded-xl border border-slate-200 bg-white p-3 text-left shadow-lg">
        <p class="mb-2 text-xs font-semibold text-slate-700">{{ __('app.board.markdown_help.title') }}</p>

        <dl class="space-y-1.5">
            @foreach ([
                ['**negrito**', 'app.board.markdown_help.bold'],
                ['*italico*', 'app.board.markdown_help.italic'],
                ['~~tiscado~~', 'app.board.markdown_help.strike'],
                ['`codigo`', 'app.board.markdown_help.code'],
                ["```\nconst a = 1;\n```", 'app.board.markdown_help.code_block'],
                ['[texto](https://exemplo.com)', 'app.board.markdown_help.link'],
                ['@mencao', 'app.board.markdown_help.mention'],
                ['# titulo 1', 'app.board.markdown_help.heading_1'],
                ['## titulo 2', 'app.board.markdown_help.heading_2'],
                ['### titulo 3', 'app.board.markdown_help.heading_3'],
                ['#### titulo 4', 'app.board.markdown_help.heading_4'],
                ['- item', 'app.board.markdown_help.list'],
                ['1. item', 'app.board.markdown_help.ordered_list'],
                ['> citacao', 'app.board.markdown_help.quote'],
            ] as [$syntax, $key])
                <div class="flex items-baseline justify-between gap-3">
                    <dt class="shrink-0 font-mono text-[0.7rem] text-slate-500" title="{{ __($key) }}">{{ $syntax }}</dt>
                    <dd class="markdown-body md-help-preview flex-1"
                        x-data="markdownBlock(@js($syntax), ['mencao'])"
                        x-html="html"></dd>
                </div>
            @endforeach
        </dl>
    </div>
</div>