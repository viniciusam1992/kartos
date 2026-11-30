const CODE_TOKEN = '\u0000c:';
const LINK_TOKEN = '\u0000l:';
const ALLOWED_PROTOCOLS = ['http:', 'https:', 'mailto:'];

const escapeHtml = (value) =>
    String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

const escapeRegExp = (value) => String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

function safeUrl(raw) {
    const value = String(raw ?? '').trim();

    if (!value) return null;
    if (value.startsWith('/') || value.startsWith('#')) return escapeHtml(value);

    let parsed;

    try {
        parsed = new URL(value, window.location.origin);
    } catch (error) {
        return null;
    }

    return ALLOWED_PROTOCOLS.includes(parsed.protocol) ? escapeHtml(parsed.href) : null;
}

function renderInline(raw, mentionNames) {
    const codeSlots = [];
    const linkSlots = [];

    let html = escapeHtml(raw).replace(/`([^`]+)`/g, (match, code) => {
        codeSlots.push(code);

        return `${CODE_TOKEN}${codeSlots.length - 1}`;
    });

    html = html.replace(/\[([^\]\n]*)\]\(([^)\s]+)\)/g, (match, label, url) => {
        const href = safeUrl(url);
        const text = label === '' ? (href ?? '') : label;

        if (!href) return text;

        linkSlots.push(`<a href="${href}" target="_blank" rel="noopener noreferrer">${text}</a>`);

        return `${LINK_TOKEN}${linkSlots.length - 1}`;
    });

    if (mentionNames.length) {
        const pattern = new RegExp(
            `(?<![a-zA-Z\u00C0-\u00FF0-9_@])@(${mentionNames.map(escapeRegExp).join('|')})(?![a-zA-Z0-9_.@])`,
            'giu',
        );

        html = html.replace(pattern, '<span class="mention mention-hover" data-mention-name="$1">@$1</span>');
    }

    /* As classes de caracteres aceitam \n de proposito: a quebra vira <br> no fim,
       e renderInline so recebe um paragrafo (linha em branco ja separou bloco),
       entao um delimitador aberto numa linha e fechado na seguinte deve casar. */
    html = html
        .replace(/\*\*\*([^*]+)\*\*\*/g, '<strong><em>$1</em></strong>')
        .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^*\w])\*([^*]+)\*(?![*\w])/g, '$1<em>$2</em>')
        .replace(/~~([^~]+)~~/g, '<del>$1</del>');

    html = html.replace(new RegExp(`${LINK_TOKEN}(\\d+)`, 'g'), (match, index) => linkSlots[Number(index)]);
    html = html.replace(new RegExp(`${CODE_TOKEN}(\\d+)`, 'g'), (match, index) => `<code>${codeSlots[Number(index)]}</code>`);

    return html;
}

const isUlItem = (line) => /^\s*[-*+]\s+/.test(line);
const isOlItem = (line) => /^\s*\d+[.)]\s+/.test(line);
const isItem = (line) => isUlItem(line) || isOlItem(line);
const isHeading = (line) => /^[ \t]{0,3}#{1,6}(?!#)[ \t]*.+$/.test(line);
const isQuote = (line) => /^\s*>/.test(line);
const FENCE = /^[ \t]{0,3}(`{3,}|~{3,})(.*)$/;
const FENCE_END = /^[ \t]{0,3}(?:`{3,}|~{3,})[ \t]*$/;
const isFence = (line) => FENCE.test(line);

function renderFence(lines, start) {
    const [, marker, info] = lines[start].match(FENCE);
    const close = new RegExp(`^[ \\t]{0,3}${marker[0] === '`' ? '`' : '~'}{${marker.length},}[ \\t]*$`);
    const buffer = [];

    let index = start + 1;

    while (index < lines.length && !close.test(lines[index])) {
        buffer.push(lines[index]);
        index += 1;
    }

    const lang = info.trim().split(/\s+/)[0] || '';
    const attr = lang ? ` class="language-${escapeHtml(lang)}"` : '';

    return { html: `<pre><code${attr}>${escapeHtml(buffer.join('\n'))}</code></pre>`, next: index + 1 };
}

/* Cerca de bloco numa linha so: ``` codigo ```. O Markdown padrao exige o
   conteudo em outra linha, entao antes isso virava a "linguagem" do bloco e
   sobrava uma barra preta vazia engolindo o resto do texto. */
function singleLineFence(line) {
    const open = line.match(FENCE);

    if (!open) return null;

    const marker = open[1];
    const close = new RegExp(`^(.*?)[ \\t]*${marker[0]}{${marker.length},}[ \\t]*$`);
    const inner = open[2].match(close);

    if (!inner || !inner[1].trim()) return null;

    return inner[1].trim();
}

function renderBlocks(raw, mentionNames) {
    const inline = (value) => renderInline(value, mentionNames);
    const lines = raw.split(/\r?\n/);
    const output = [];

    let index = 0;

    while (index < lines.length) {
        const line = lines[index];

        if (!line.trim()) {
            index += 1;

            continue;
        }

        if (isFence(line)) {
            const single = singleLineFence(line);

            if (single !== null) {
                output.push(`<pre><code>${escapeHtml(single)}</code></pre>`);
                index += 1;

                continue;
            }

            const block = renderFence(lines, index);

            output.push(block.html);
            index = block.next;

            continue;
        }

        if (isHeading(line)) {
            const match = line.match(/^[ \t]{0,3}(#{1,6})(?!#)[ \t]*(.+)$/);
            const level = match[1].length;

            output.push(`<h${level}>${inline(match[2])}</h${level}>`);
            index += 1;

            continue;
        }

        if (isQuote(line)) {
            const buffer = [];

            while (index < lines.length && isQuote(lines[index])) {
                buffer.push(lines[index].replace(/^\s*>\s?/, ''));
                index += 1;
            }

            output.push(`<blockquote>${buffer.map(inline).join('<br>')}</blockquote>`);

            continue;
        }

        if (isItem(line)) {
            const ordered = isOlItem(line);
            const items = [];

            while (index < lines.length && isItem(lines[index]) && isOlItem(lines[index]) === ordered) {
                items.push(lines[index].replace(ordered ? /^\s*\d+[.)]\s+/ : /^\s*[-*+]\s+/, ''));
                index += 1;
            }

            const tag = ordered ? 'ol' : 'ul';

            output.push(`<${tag}>${items.map((item) => `<li>${inline(item)}</li>`).join('')}</${tag}>`);

            continue;
        }

        const paragraph = [];

        while (
            index < lines.length &&
            lines[index].trim() &&
            !isHeading(lines[index]) &&
            !isQuote(lines[index]) &&
            !isItem(lines[index]) &&
            !isFence(lines[index])
        ) {
            paragraph.push(lines[index]);
            index += 1;
        }

        /* inline() roda no paragrafo inteiro e so depois a quebra vira <br>: applying
           linha a linha fazia um **negrito** aberto numa linha e fechado na seguinte
           nunca casar. */
        output.push(`<p>${inline(paragraph.join('\n')).replace(/\n/g, '<br>')}</p>`);
    }

    return output.join('');
}

export function renderMarkdown(text, mentionNames = []) {
    const raw = String(text ?? '');

    if (!raw.trim()) return '';

    const names = [...new Set(mentionNames.map((name) => String(name ?? '').trim()).filter(Boolean))].sort(
        (a, b) => b.length - a.length,
    );

    return renderBlocks(raw, names);
}

export function registerMarkdown(Alpine) {
    Alpine.store('mentions', { names: [] });

    /* names fixa os nomes de mencao em vez de ler o store: o preview do popover de
   formatacao usa, onde "mencao" nao e um membro do board e sairia como texto. */
    Alpine.data('markdownBlock', (source = '', names = null) => ({
        html: '',

        init() {
            const store = Alpine.store('mentions');
            const memberList = Array.isArray(Alpine.store('mentionUsers')) ? Alpine.store('mentionUsers') : [];

            this.html = renderMarkdown(source, names ?? (store ? store.names : []));

            this.$nextTick(() => {
                const container = this.$el;
                if (!container) return;
                container.querySelectorAll('.mention-hover').forEach((el) => {
                    if (el.dataset.mentionBound) return;
                    el.dataset.mentionBound = '1';
                    const name = el.dataset.mentionName || el.textContent.replace(/^@/, '').trim();
                    const user = memberList.find((u) => (u.name || '').toLowerCase() === name.toLowerCase());
                    if (!user) return;
                    let tip = el.querySelector('.mention-tooltip');
                    if (!tip) {
                        tip = document.createElement('span');
                        tip.className = 'mention-tooltip';
                        const safeName = escapeHtml(user.name || '');
                        const initials = (user.name || '').split(' ').filter(Boolean).map((p) => p[0]).slice(0, 2).join('');
                        const avatar = user.avatar
                            ? `<img src="${escapeHtml(user.avatar)}" alt="" class="size-6 rounded-full object-cover">`
                            : `<span class="flex size-6 items-center justify-center rounded-full bg-slate-100 text-[10px] font-semibold uppercase tracking-wide text-slate-700">${escapeHtml(initials)}</span>`;
                        tip.innerHTML = `<span class="flex items-center gap-2 rounded-lg px-2.5 py-1 text-xs"><span class="shrink-0">${avatar}</span><span class="font-medium">${safeName}</span></span>`;
                        el.appendChild(tip);
                    }
                    el.addEventListener('mouseenter', () => tip.classList.add('show'));
                    el.addEventListener('mouseleave', () => tip.classList.remove('show'));
                });
            });
        },
    }));
}
