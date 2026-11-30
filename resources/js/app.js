import './bootstrap';
import { createIcons } from 'lucide';
import { icons } from './icons';
import Cropper from 'cropperjs';
import { MAX_FILE_SIZE, prepareAndUpload, isDarkTopStrip } from './utils/resizeImage';
import { registerMarkdown } from './markdown';
import { registerModalScroll } from './modalScroll';
import { registerLightbox } from './lightbox';
import { monthCells } from './calendar';

function refreshIcons() {
    const pending = document.querySelectorAll('i[data-lucide], span[data-lucide]');
    if (!pending.length) return;
    createIcons({ icons });
    // lucide copia data-lucide para o <svg> gerado, entao a proxima chamada casaria
    // com todos os icones ja renderizados e reescreveria a pagina inteira (flicker).
    document.querySelectorAll('svg[data-lucide]').forEach((el) => el.removeAttribute('data-lucide'));
    // createIcons substitui <i>/<span> por <svg> e deixa intacto o que nao
    // encontrou no mapa. Como o mapa so tem os icones em uso, sobrar algum
    // placeholder aqui significa icone novo fora do mapa: falha alto em vez de
    // sumir em silencio.
    const missing = [...document.querySelectorAll('i[data-lucide], span[data-lucide]')]
        .map((el) => el.getAttribute('data-lucide'));
    if (missing.length) {
        console.error('[lucide] icone ausente do mapa em resources/js/icons.js:', [...new Set(missing)].join(', '));
    }
}

let iconsRefreshQueued = false;

function queueRefreshIcons() {
    if (iconsRefreshQueued) return;
    iconsRefreshQueued = true;
    requestAnimationFrame(() => {
        iconsRefreshQueued = false;
        refreshIcons();
    });
}

function mutationsNeedIconRefresh(mutations) {
    for (const mutation of mutations) {
        for (const node of mutation.addedNodes) {
            if (node.nodeType !== Node.ELEMENT_NODE) continue;
            if (node.matches?.('[data-lucide]') || node.querySelector?.('[data-lucide]')) return true;
        }
        for (const node of mutation.removedNodes) {
            if (node.nodeType !== Node.ELEMENT_NODE) continue;
            if (node.matches?.('[data-lucide]')) return true;
        }
    }
    return false;
}

function registerCustomSelect(Alpine) {
    Alpine.data('customSelect', (config = {}) => ({
        open: false,
        highlight: 0,
        value: config.value ?? null,
        options: config.options ?? [],
        disabled: config.disabled ?? false,
        placeholder: config.placeholder ?? '',
        iconOnly: config.iconOnly ?? false,

        optionEls() {
            return this.$refs.panel.querySelectorAll('button[role="option"]');
        },

        selected() {
            const current = String(this.value ?? '');
            const option = this.options.find((item) => String(item.value) === current);
            if (option) {
                return {
                    value: current,
                    label: option.label,
                    emoji: option.emoji || '',
                    swatch: option.swatch || '',
                };
            }
            return { value: current, label: this.placeholder, emoji: '', swatch: '' };
        },

        toggle() {
            if (this.disabled) return;
            this.open ? this.close() : this.openPanel();
        },

        openPanel() {
            if (this.disabled || this.open) return;
            if (!this.positionPanel()) return;
            this.open = true;
            this.bindReposition();
            const current = String(this.value ?? '');
            this.highlight = this.options.findIndex((item) => String(item.value) === current);
            if (this.highlight < 0) this.highlight = 0;
            this.$nextTick(() => {
                this.focusOption(this.highlight);
                this.scrollToHighlight();
            });
        },

        close(focus = true) {
            if (!this.open) return;
            this.open = false;
            this.unbindReposition();
            if (focus) this.$nextTick(() => this.$refs.button?.focus());
        },

        positionPanel() {
            const btn = this.$refs.button;
            const panel = this.$refs.panel;
            if (!btn || !panel) return false;

            const r = btn.getBoundingClientRect();
            const vh = window.innerHeight;
            const vw = window.innerWidth;
            if (r.width === 0 || r.bottom < 0 || r.top > vh || r.right < 0 || r.left > vw) return false;

            const gap = 6;
            const margin = 8;
            const spaceBelow = vh - r.bottom - gap - margin;
            const spaceAbove = r.top - gap - margin;
            const openAbove = spaceBelow < 220 && spaceAbove > spaceBelow;
            const maxHeight = Math.max(120, Math.min(260, openAbove ? spaceAbove : spaceBelow));
            const width = Math.min(Math.max(r.width, 180), vw - margin * 2);
            const left = Math.min(Math.max(r.left, margin), vw - width - margin);

            panel.style.position = 'fixed';
            panel.style.zIndex = '70';
            panel.style.width = `${Math.round(width)}px`;
            panel.style.maxHeight = `${Math.round(maxHeight)}px`;
            panel.style.left = `${Math.round(left)}px`;
            if (openAbove) {
                panel.style.top = 'auto';
                panel.style.bottom = `${Math.round(vh - r.top + gap)}px`;
            } else {
                panel.style.bottom = 'auto';
                panel.style.top = `${Math.round(r.bottom + gap)}px`;
            }
            return true;
        },

        bindReposition() {
            if (this._reposition) return;
            this._reposition = () => {
                if (!this.open) return;
                if (!this.positionPanel()) this.close(false);
            };
            window.addEventListener('resize', this._reposition);
            window.addEventListener('scroll', this._reposition, true);
        },

        unbindReposition() {
            if (!this._reposition) return;
            window.removeEventListener('resize', this._reposition);
            window.removeEventListener('scroll', this._reposition, true);
            this._reposition = null;
        },

        destroy() {
            this.unbindReposition();
        },

        selectValue(value) {
            this.value = String(value);
            this.close();
        },

        moveHighlight(dir) {
            const options = this.optionEls();
            this.highlight = (this.highlight + dir + options.length) % options.length;
            this.scrollToHighlight();
        },

        focusOption(index) {
            this.optionEls()[index]?.focus();
        },

        scrollToHighlight() {
            this.$refs.panel.querySelector('button[role="option"]:nth-child(' + (this.highlight + 1) + ')')
                ?.scrollIntoView({ block: 'nearest' });
        },

        onKeydown(e) {
            if (e.key === 'Escape') {
                if (this.open) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.close();
                }
                return;
            }
            if (this.open) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.openPanel();
            }
        },

        onOptionKeydown(e, index) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                this.moveHighlight(e.key === 'ArrowDown' ? 1 : -1);
                this.focusOption(this.highlight);
            } else if (e.key === 'Home' || e.key === 'End') {
                e.preventDefault();
                this.highlight = e.key === 'Home' ? 0 : this.optionEls().length - 1;
                this.focusOption(this.highlight);
            } else if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.optionEls()[this.highlight]?.click();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                this.close();
            }
        },
    }));

    Alpine.data('floatMenu', (initial = {}) => ({
        ...initial,
        open: false,

        toggle() {
            this.open ? this.close() : this.openPanel();
        },

        openPanel() {
            if (this.open) return;
            if (!this.$refs.panel) return;

            if (!this.positionPanel()) return;
            this.open = true;
            this.bindReposition();
        },

        close(focus = true) {
            if (!this.open) return;
            this.open = false;
            this.unbindReposition();
            if (focus) this.$nextTick(() => this.$refs.anchor?.focus());
        },

        positionPanel() {
            const anchor = this.$refs.anchor;
            const panel = this.$refs.panel;
            if (!anchor || !panel) return false;

            // O painel precisa de wire:ignore.self no blade: sem isso o morph
            // do Livewire limpa o style inline acima e o dropdown salta de lugar.
            const r = anchor.getBoundingClientRect();
            const vh = window.innerHeight;
            const vw = window.innerWidth;
            if (r.width === 0) return false;

            const gap = 6;
            const margin = 8;
            const spaceBelow = vh - r.bottom - gap - margin;
            const spaceAbove = r.top - gap - margin;
            const openAbove = spaceBelow < 220 && spaceAbove > spaceBelow;

            const mw = parseFloat(getComputedStyle(panel).maxWidth);
            if (mw) panel.style.width = `${Math.min(mw, vw - 16)}px`;

            panel.style.position = 'fixed';
            panel.style.zIndex = '70';
            if (openAbove) {
                panel.style.top = 'auto';
                panel.style.bottom = `${Math.round(vh - r.top + gap)}px`;
            } else {
                panel.style.bottom = 'auto';
                panel.style.top = `${Math.round(r.bottom + gap)}px`;
            }

            const w = panel.offsetWidth > 0
                ? panel.offsetWidth
                : (parseFloat(panel.style.width) || panel.getBoundingClientRect().width || 0);
            const left = Math.max(margin, Math.min(r.left, vw - w - margin));
            panel.style.left = `${Math.round(left)}px`;
            return true;
        },

        bindReposition() {
            if (this._reposition) return;
            this._reposition = () => {
                if (!this.open) return;
                if (!this.positionPanel()) this.close(false);
            };
            window.addEventListener('resize', this._reposition);
            window.addEventListener('scroll', this._reposition, true);
            document.addEventListener('livewire:morphed', this._reposition);
        },

        unbindReposition() {
            if (!this._reposition) return;
            window.removeEventListener('resize', this._reposition);
            window.removeEventListener('scroll', this._reposition, true);
            document.removeEventListener('livewire:morphed', this._reposition);
            this._reposition = null;
        },

        destroy() {
            this.unbindReposition();
        },
    }));
}

function registerToasts(Alpine) {
    Alpine.data('toasts', () => ({
        items: [],
        init() {
            this.$watch('items', () => this.$nextTick(() => refreshIcons()));
        },
        showToast(type, message) {
            const id = (Math.random() + 1).toString(36).slice(2);
            this.items.push({ id, type, message, entering: true, leaving: false });
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    const toast = this.items.find((t) => t.id === id);
                    if (toast) {
                        toast.entering = false;
                    }
                });
            });
            setTimeout(() => this.dismiss(id), 4000);
        },
        dismiss(id) {
            const toast = this.items.find((t) => t.id === id);
            if (!toast || toast.leaving) return;
            toast.leaving = true;
            setTimeout(() => {
                this.items = this.items.filter((t) => t.id !== id);
            }, 200);
        },
    }));
}

function registerConfirm(Alpine) {
    Alpine.data('confirmDialog', () => ({
        open: false,
        title: '',
        message: '',
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        _resolve: null,

        init() {
            if (this.$root.dataset.confirmTitle) this.title = this.$root.dataset.confirmTitle;
            if (this.$root.dataset.confirmLabel) this.confirmLabel = this.$root.dataset.confirmLabel;
            if (this.$root.dataset.cancelLabel) this.cancelLabel = this.$root.dataset.cancelLabel;
        },

        ask(detail) {
            this.title = detail.title || this.title;
            this.message = detail.message ?? '';
            this._resolve = detail.resolve;
            this.open = true;
            this.$nextTick(() => this.$refs.cancelBtn?.focus());
        },

        confirmAction() {
            const resolve = this._resolve;
            this.close();
            resolve?.(true);
        },

        cancel() {
            const resolve = this._resolve;
            this.close();
            resolve?.(false);
        },

        close() {
            this.open = false;
            this._resolve = null;
        },
    }));

    Alpine.magic('confirm', () => (message, options = {}) => new Promise((resolve) => {
        window.dispatchEvent(new CustomEvent('confirm-ask', {
            detail: { message, ...options, resolve },
        }));
    }));
}

function registerUrlSync() {
    document.addEventListener('livewire:init', () => {
        Livewire.on('sync-url', ({ url }) => history.replaceState({}, '', url));
    });
}

function pad2(n) {
    return String(n).padStart(2, '0');
}

function registerDatePicker(Alpine) {
    const MONTHS = {
        pt: ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'],
        en: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    };
    const WEEKDAYS = {
        pt: ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'],
        en: ['S', 'M', 'T', 'W', 'T', 'F', 'S'],
    };

    Alpine.data('datePicker', (config = {}) => ({
        model: config.model ?? null,
        value: config.value ?? null,
        locale: config.locale ?? 'pt',
        labels: config.labels ?? {},
        overdue: config.overdue ?? false,
        open: false,
        viewYear: null,
        viewMonth: null,
        months: MONTHS[config.locale ?? 'pt'],
        weekdays: WEEKDAYS[config.locale ?? 'pt'],

        init() {
            const d = this.value ? new Date(this.value + 'T00:00:00') : new Date();
            this.viewYear = d.getFullYear();
            this.viewMonth = d.getMonth();
            this._closeAll = () => this.close(false);
            window.addEventListener('kanban:close-date-pickers', this._closeAll);
        },

        destroy() {
            window.removeEventListener('kanban:close-date-pickers', this._closeAll);
        },

        todayIso() {
            const n = new Date();
            return `${n.getFullYear()}-${pad2(n.getMonth() + 1)}-${pad2(n.getDate())}`;
        },

        displayValue() {
            if (!this.value) return '';
            const [y, m, d] = this.value.split('-');
            return this.locale === 'pt' ? `${d}/${m}/${y}` : `${m}/${d}/${y}`;
        },

        placeholderLabel() {
            return this.labels.placeholder ?? '';
        },

        clearLabel() {
            return this.labels.clear ?? 'Clear';
        },

        ariaLabel() {
            return this.placeholderLabel || (this.labels.pick ?? 'Date');
        },

        prevMonthLabel() {
            return this.labels.prevMonth ?? 'Previous month';
        },

        nextMonthLabel() {
            return this.labels.nextMonth ?? 'Next month';
        },

        todayLabel() {
            return this.labels.today ?? 'Today';
        },

        isOverdue() {
            return Boolean(this.overdue && this.value && this.value < this.todayIso());
        },

        viewLabel() {
            return `${this.months[this.viewMonth]} ${this.viewYear}`;
        },

        cells() {
            return monthCells(this.viewYear, this.viewMonth, this.todayIso());
        },

        prevMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear -= 1;
            } else {
                this.viewMonth -= 1;
            }
        },

        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear += 1;
            } else {
                this.viewMonth += 1;
            }
        },

        select(iso) {
            this.value = iso;
            this.$wire.set(this.model, iso);
            this.close();
        },

        clear() {
            this.$wire.set(this.model, null);
            this.close();
        },

        today() {
            this.select(this.todayIso());
        },

        toggle() {
            this.open ? this.close() : this.openPanel();
        },

        openPanel() {
            if (this.open) return;
            if (!this.positionPanel()) return;
            this.open = true;
            this.bindReposition();
        },

        close(focus = true) {
            if (!this.open) return;
            this.open = false;
            this.unbindReposition();
            if (focus) this.$nextTick(() => this.$refs.trigger?.focus());
        },

        positionPanel() {
            const trigger = this.$refs.trigger;
            const panel = this.$refs.panel;
            if (!trigger || !panel) return false;

            const r = trigger.getBoundingClientRect();
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            if (r.width === 0 || r.bottom < 0 || r.top > vh || r.right < 0 || r.left > vw) return false;

            const gap = 6;
            const margin = 8;
            const spaceBelow = vh - r.bottom - gap - margin;
            const spaceAbove = r.top - gap - margin;
            const openAbove = spaceBelow < 300 && spaceAbove > spaceBelow;
            // o calendário mantém o próprio tamanho: acompanhar a largura do campo desalinha os dias
            const width = Math.min(264, vw - margin * 2);

            panel.style.position = 'fixed';
            panel.style.zIndex = '70';
            panel.style.width = `${Math.round(width)}px`;
            panel.style.left = `${Math.round(Math.min(Math.max(r.left, margin), vw - width - margin))}px`;
            if (openAbove) {
                panel.style.top = 'auto';
                panel.style.bottom = `${Math.round(vh - r.top + gap)}px`;
            } else {
                panel.style.bottom = 'auto';
                panel.style.top = `${Math.round(r.bottom + gap)}px`;
            }
            return true;
        },

        bindReposition() {
            if (this._reposition) return;
            this._reposition = () => {
                if (!this.open) return;
                if (!this.positionPanel()) this.close(false);
            };
            window.addEventListener('resize', this._reposition);
            window.addEventListener('scroll', this._reposition, true);
        },

        unbindReposition() {
            if (!this._reposition) return;
            window.removeEventListener('resize', this._reposition);
            window.removeEventListener('scroll', this._reposition, true);
            this._reposition = null;
        },

        destroy() {
            this.unbindReposition();
        },
    }));
}

function registerKanbanDrag(Alpine) {
    Alpine.data('kanbanDrag', () => ({
        _drag: null,
        _placeholder: null,
        _dropColumnEl: null,
        _floatingCard: null,
        scrollDragging: false,
        scrollMoved: false,
        scrollStartX: 0,
        scrollStartY: 0,
        scrollContainer: null,

        startScrollDrag(e) {
            if (e.button !== 0 || e.ctrlKey || e.metaKey) return;

            const interactive = e.target.closest(
                '.kanban-card, .kanban-column-header button, .kanban-dropzone, a, button, input, textarea, select'
            );
            if (interactive) return;

            const board = e.currentTarget;
            this.scrollDragging = true;
            this.scrollMoved = false;
            this.scrollStartX = e.clientX;
            this.scrollStartY = e.clientY;
            this.scrollContainer = board;
            board.style.scrollBehavior = 'auto';
            document.body.classList.add('scroll-dragging');

            const onMove = (ev) => {
                if (!this.scrollDragging) return;

                const dx = ev.clientX - this.scrollStartX;
                const dy = ev.clientY - this.scrollStartY;

                if (!this.scrollMoved) {
                    if (Math.hypot(dx, dy) < 5) return;
                    this.scrollMoved = true;
                    ev.preventDefault();
                }

                this.scrollContainer.scrollLeft = this.scrollContainer.scrollLeft - dx;
                this.scrollStartX = ev.clientX;
            };

            const onUp = () => {
                if (this.scrollContainer) {
                    this.scrollContainer.style.scrollBehavior = '';
                }
                this.scrollDragging = false;
                this.scrollMoved = false;
                this.scrollContainer = null;
                document.body.classList.remove('scroll-dragging');
                document.removeEventListener('mousemove', onMove);
                document.removeEventListener('mouseup', onUp);
            };

            document.addEventListener('mousemove', onMove);
            document.addEventListener('mouseup', onUp);
        },

        startCardDrag(e) {
            if (e.button !== 0 || this._drag) return;

            const card = e.target.closest('.kanban-card');
            if (!card || card.dataset.canMove === 'false') return;
            e.preventDefault();

            const cardId = parseInt(card.dataset.cardId || '0', 10);
            const originColumn = card.closest('.kanban-column');
            const originContainer = card.parentElement;
            const originIndex = [...originContainer.children]
                .filter((child) => child.matches('.kanban-card'))
                .indexOf(card);

            const drag = {
                cardId,
                pointerId: e.pointerId,
                card,
                originColumn,
                originColumnId: originColumn ? parseInt(originColumn.dataset.columnId || '0', 10) : 0,
                originContainer,
                originIndex,
                rect: card.getBoundingClientRect(),
                offsetX: e.clientX - card.getBoundingClientRect().left,
                offsetY: e.clientY - card.getBoundingClientRect().top,
                startX: e.clientX,
                startY: e.clientY,
                moved: false,
                clientX: e.clientX,
                clientY: e.clientY,
                columnEl: originColumn,
                index: 0,
                beforeEl: null,
            };
            this._drag = drag;

            try {
                card.setPointerCapture?.(e.pointerId);
            } catch (err) { /* ignore */ }

            const positionCard = () => {
                card.style.transform =
                    `translate3d(${drag.clientX - drag.offsetX}px, ${drag.clientY - drag.offsetY}px, 0) rotate(1.5deg) scale(1.04)`;
            };

            const updateDrop = () => {
                let drop;
                try {
                    drop = this.resolveDrop(drag);
                } catch (err) {
                    drag.columnEl = null;
                    this.hideDropUi();
                    return;
                }

                if (!drop.columnEl) {
                    drag.columnEl = null;
                    this.hideDropUi();
                    return;
                }

                drag.columnEl = drop.columnEl;
                drag.index = drop.index;
                drag.beforeEl = drop.beforeEl;
                this.updateDropUi(drop.columnEl, drop.cards, drop.beforeEl);
            };

            let scrollRaf = null;
            let swallowClick = null;
            const autoScroll = () => {
                if (!this._drag) return;

                const board = document.querySelector('.kanban-board');
                const br = board.getBoundingClientRect();
                // Rolagem horizontal (troca de coluna) com a mesma aceleracao
                // da vertical: 4px/frame longe, ate 30px/frame colado na borda.
                const hedge = 80;
                let hstep = 0;
                if (drag.clientX < br.left + hedge) {
                    hstep = -Math.max(4, Math.ceil(Math.min(1, (br.left + hedge - drag.clientX) / hedge) * 30));
                } else if (drag.clientX > br.right - hedge) {
                    hstep = Math.max(4, Math.ceil(Math.min(1, (drag.clientX - (br.right - hedge)) / hedge) * 30));
                }
                if (hstep !== 0) board.scrollLeft += hstep;

                const drop = this.resolveDrop(drag);
                if (drop.columnEl) {
                    drag.columnEl = drop.columnEl;
                    drag.index = drop.index;
                    drag.beforeEl = drop.beforeEl;

                    // Rolagem vertical acelera conforme o ponteiro se aproxima
                    // da borda da coluna (4px/frame longe, ate 30px/frame colado).
                    const cr = drop.cards?.getBoundingClientRect();
                    if (cr) {
                        const edge = 80;
                        let step = 0;
                        if (drag.clientY < cr.top + edge) {
                            step = -Math.max(4, Math.ceil(Math.min(1, (cr.top + edge - drag.clientY) / edge) * 30));
                        } else if (drag.clientY > cr.bottom - edge) {
                            step = Math.max(4, Math.ceil(Math.min(1, (drag.clientY - (cr.bottom - edge)) / edge) * 30));
                        }
                        if (step !== 0) drop.cards.scrollTop += step;
                    }

                    this.updateDropUi(drop.columnEl, drop.cards, drop.beforeEl);
                } else {
                    drag.columnEl = null;
                    this.hideDropUi();
                }

                scrollRaf = requestAnimationFrame(autoScroll);
            };

            const beginMove = () => {
                drag.moved = true;
                card.classList.add('drag-fab');
                card.style.position = 'fixed';
                card.style.left = '0';
                card.style.top = '0';
                card.style.width = `${drag.rect.width}px`;
                card.style.zIndex = '50';
                card.style.pointerEvents = 'none';
                document.body.appendChild(card);
                document.body.classList.add('card-dragging');

                // Sem scroll suave durante o arrasto: cada incremento do
                // auto-scroll precisa ser aplicado na hora, senao o board
                // "corre atras" do ponteiro ao trocar de coluna.
                document.querySelector('.kanban-board').style.scrollBehavior = 'auto';

                const leaveDiv = document.createElement('div');
                leaveDiv.className = 'kanban-drag-leave';
                leaveDiv.style.height = `${drag.rect.height}px`;
                const originItems = [...drag.originContainer.children]
                    .filter((child) => child.matches('.kanban-card'));
                drag.originContainer.insertBefore(leaveDiv, originItems[drag.originIndex] ?? null);
                drag.leaveDiv = leaveDiv;
                requestAnimationFrame(() => {
                    leaveDiv.style.height = '0';
                    leaveDiv.style.opacity = '0';
                });
                setTimeout(() => leaveDiv.remove(), 220);

                positionCard();
                scrollRaf = requestAnimationFrame(autoScroll);

                swallowClick = (ev) => {
                    ev.preventDefault();
                    ev.stopPropagation();
                    document.removeEventListener('click', swallowClick, true);
                    swallowClick = null;
                };
                document.addEventListener('click', swallowClick, true);
                setTimeout(() => {
                    if (swallowClick) {
                        document.removeEventListener('click', swallowClick, true);
                        swallowClick = null;
                    }
                }, 400);
            };

            const onMove = (ev) => {
                if (ev.pointerId !== drag.pointerId) return;
                ev.preventDefault();

                drag.clientX = ev.clientX;
                drag.clientY = ev.clientY;

                if (!drag.moved) {
                    if (Math.hypot(ev.clientX - drag.startX, ev.clientY - drag.startY) < 5) return;
                    beginMove();
                }

                positionCard();
                updateDrop();
            };

            const finish = (cancelled) => {
                window.removeEventListener('pointermove', onMove);
                window.removeEventListener('pointerup', finish);
                window.removeEventListener('pointercancel', cancel);
                window.removeEventListener('keydown', cancel);
                cancelAnimationFrame(scrollRaf);

                document.querySelector('.kanban-board').style.scrollBehavior = '';

                if (cancelled && swallowClick) {
                    document.removeEventListener('click', swallowClick, true);
                    swallowClick = null;
                }

                let shouldMove = false;
                let targetColumnId = 0;
                let index = 0;

                if (!cancelled && drag.moved) {
                    let drop = null;
                    try {
                        drop = this.resolveDrop(drag);
                    } catch (err) {
                        drop = null;
                    }
                    const columnEl = (drop && drop.columnEl) || drag.columnEl;
                    const ind = drop && drop.index >= 0 ? drop.index : drag.index;

                    if (columnEl && ind >= 0) {
                        const sameColumn = parseInt(columnEl.dataset.columnId || '0', 10) === drag.originColumnId;
                        if (!(sameColumn && ind === drag.originIndex)) {
                            shouldMove = true;
                            targetColumnId = parseInt(columnEl.dataset.columnId || '0', 10);
                            index = ind;
                        }
                    }
                }

                let settleRect = null;
                if (shouldMove) {
                    settleRect = this._placeholder?.isConnected ? this._placeholder.getBoundingClientRect() : null;
                    this._dropColumnEl?.classList.remove('kanban-column-droptarget');
                    this._dropColumnEl = null;
                } else {
                    this.hideDropUi();
                }
                document.body.classList.remove('card-dragging');

                if (shouldMove) {
                    const cardId = drag.cardId;
                    this._floatingCard = drag.card;
                    this._drag = null;

                    this.settleFloatingCard(settleRect);

                    const settleAt = performance.now() + 180;
                    const release = () => {
                        const wait = settleAt - performance.now();
                        if (wait > 0) {
                            setTimeout(release, wait);
                            return;
                        }
                        this.hideDropUi();
                        this.releaseFloatingCard();
                    };
                    setTimeout(release, 500);

                    try {
                        const wire = this.getWire();
                        let res;
                        try {
                            res = wire && wire.call
                                ? wire.call('moveCard', cardId, targetColumnId, index)
                                : (typeof wire?.moveCard === 'function' ? wire.moveCard(cardId, targetColumnId, index) : undefined);
                        } catch (err) {
                        }
                        if (res && typeof res.then === 'function') {
                            res.then(release, release);
                        }
                    } catch (err) {
                        release();
                    }
                } else {
                    this.restoreFloatingCard();
                }

                window.removeEventListener('pointermove', onMove);
                window.removeEventListener('pointerup', onUp);
                window.removeEventListener('pointercancel', cancel);
                window.removeEventListener('keydown', cancel);
            };

            const cancel = (ev) => {
                if (ev.type === 'keydown' && ev.key !== 'Escape') return;
                finish(true);
            };

            const onUp = (ev) => {
                if (ev.pointerId !== drag.pointerId) return;
                finish(false);
            };

            window.addEventListener('pointermove', onMove, { passive: false });
            window.addEventListener('pointerup', onUp);
            window.addEventListener('pointercancel', cancel);
            window.addEventListener('keydown', cancel);
        },

        settleFloatingCard(rect) {
            const card = this._floatingCard;
            if (!card || !rect) return;

            card.style.transition = 'transform 180ms cubic-bezier(0.2, 0.8, 0.2, 1), width 180ms ease-out';
            card.style.width = `${rect.width}px`;
            card.style.transform = `translate3d(${rect.left}px, ${rect.top}px, 0)`;
        },

        restoreFloatingCard() {
            const drag = this._drag;
            this._drag = null;
            if (!drag || !drag.moved) return;

            const card = drag.card;
            card.classList.remove('drag-fab');
            card.style.position = '';
            card.style.left = '';
            card.style.top = '';
            card.style.width = '';
            card.style.zIndex = '';
            card.style.pointerEvents = '';
            card.style.transform = '';

            drag.leaveDiv?.remove();

            const items = [...drag.originContainer.children]
                .filter((child) => child.matches('.kanban-card'));
            drag.originContainer.insertBefore(card, items[drag.originIndex] ?? null);
        },

        releaseFloatingCard() {
            if (!this._floatingCard) return;
            const card = this._floatingCard;
            this._floatingCard = null;
            card.remove();
        },

        resolveDrop(drag) {
            const el = document.elementFromPoint(drag.clientX, drag.clientY);
            const columnEl = el?.closest('.kanban-column') ?? null;
            if (!columnEl) return { columnEl: null, index: -1 };

            const cards = columnEl.querySelector('.kanban-column-cards');
            const items = [...(cards?.children ?? [])]
                .filter((child) => child.matches('.kanban-card'));

            let index = items.length;
            for (let i = 0; i < items.length; i++) {
                const r = items[i].getBoundingClientRect();
                if (drag.clientY < r.top + r.height / 2) {
                    index = i;
                    break;
                }
            }
            return { columnEl, index, cards, beforeEl: items[index] ?? null };
        },

        getWire() {
            const el = document.querySelector('.kanban-board');
            if (el && window.Alpine) {
                const proxy = Alpine.$data(el);
                if (proxy && proxy.$wire && typeof proxy.$wire.call === 'function') return proxy.$wire;
            }
            if (this.$wire && typeof this.$wire.call === 'function') return this.$wire;
            return null;
        },

        updateDropUi(columnEl, cards, beforeEl) {
            if (this._dropColumnEl && this._dropColumnEl !== columnEl) {
                this._dropColumnEl.classList.remove('kanban-column-droptarget');
            }
            this._dropColumnEl = columnEl;
            columnEl.classList.add('kanban-column-droptarget');

            let ph = this._placeholder;
            if (!ph) {
                ph = document.createElement('div');
                ph.className = 'kanban-drop-placeholder';
                ph.style.height = '0';
                ph.style.opacity = '0';
                this._placeholder = ph;
            }

            const inPlace = ph.parentNode === cards && ph.nextElementSibling === beforeEl;
            if (!inPlace && cards) {
                const height = this._drag?.rect.height ?? 56;
                cards.insertBefore(ph, beforeEl);
                requestAnimationFrame(() => {
                    ph.style.height = `${height}px`;
                    ph.style.opacity = '1';
                });
            }
        },

        hideDropUi() {
            if (this._placeholder?.parentNode) {
                this._placeholder.parentNode.removeChild(this._placeholder);
            }
            this._dropColumnEl?.classList.remove('kanban-column-droptarget');
            this._dropColumnEl = null;
        },
    }));
}

function registerAttachmentUpload(Alpine) {
    Alpine.data('attachmentUpload', () => ({
        processing: false,
        uploading: false,

        async handleAttachment(event) {
            const files = Array.from(event.target.files ?? []);
            event.target.value = '';
            if (!files.length) return;

            this.processing = true;
            this.uploading = true;

            try {
                await this.uploadAll(files, 0);
            } finally {
                this.processing = false;
                this.uploading = false;
            }
        },

        async uploadAll(files, index) {
            if (index >= files.length) return;

            const file = files[index];

            if (file.size > MAX_FILE_SIZE) {
                window.dispatchEvent(new CustomEvent('toast', {
                    detail: {
                        type: 'error',
                        message: this.$root.dataset.tooLargeMsg,
                    },
                }));
                return this.uploadAll(files, index + 1);
            }

            const uploaded = await prepareAndUpload({
                wire: this.$wire,
                property: 'newCardAttachment',
                file,
                tooLargeMessage: this.$root.dataset.tooLargeMsg,
            });

            if (uploaded) {
                await this.$wire.call('uploadAttachment');
            }

            return this.uploadAll(files, index + 1);
        },
    }));
}

function registerWallpaperUpload(Alpine) {
    Alpine.data('wallpaperUpload', () => ({
        processing: false,
        uploading: false,
        isDark: false,

        handleWallpaper(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file) return;

            prepareAndUpload({
                wire: this.$wire,
                property: 'newWallpaper',
                file,
                tooLargeMessage: this.$root.dataset.tooLargeMsg,
                onImage: (image) => {
                    this.isDark = isDarkTopStrip(image);
                },
                onState: (state) => {
                    this.processing = state.processing;
                    this.uploading = state.uploading;
                },
                onUploaded: () => this.$wire.call('uploadWallpaper', this.isDark),
            });
        },
    }));
}

const AVATAR_CROP_SIZE = 512;

function registerAvatarUpload(Alpine) {
    Alpine.data('avatarUpload', () => ({
        processing: false,
        uploading: false,
        cropImage: null,
        pendingFile: null,
        cropper: null,

        handleAvatar(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                window.dispatchEvent(new CustomEvent('toast', {
                    detail: { type: 'error', message: this.$root.dataset.notImageMsg ?? 'Invalid image' },
                }));
                return;
            }

            this.pendingFile = file;
            this.cropImage = URL.createObjectURL(file);
        },

        async initCropper() {
            await this.$nextTick();
            const img = this.$refs.cropImg;
            if (!img) return;

            this.clearCropper();

            this.cropper = new Cropper(img);

            const canvas = this.cropper.getCropperCanvas();
            canvas?.classList.add('cropper-area');
            if (canvas) canvas.background = false;

            // O shade escurece a area de fora e o handle "move" e o véu branco
            // sobre o recorte. Os dois acompanham o formato redondo da seleção.
            const shade = canvas?.querySelector('cropper-shade');
            if (shade) shade.style.borderRadius = '100%';

            const selection = this.cropper.getCropperSelection();
            if (selection) {
                selection.aspectRatio = 1;
                selection.initialCoverage = 0.8;
                selection.classList.add('cropper-selection-round');

                const grid = selection.querySelector('cropper-grid');
                if (grid) grid.style.display = 'none';

                selection.querySelectorAll('cropper-handle').forEach((handle) => {
                    handle.style.borderRadius = '100%';
                    const action = handle.getAttribute('action') || '';
                    // O veu branco do handle de mover cobre a imagem recortada.
                    if (action === 'move') handle.setAttribute('theme-color', 'transparent');
                    if (/^(ne|nw|se|sw)-resize$/.test(action)) {
                        handle.style.display = 'none';
                    }
                });
            }
        },

        async rotate(degrees) {
            const image = this.cropper?.getCropperImage();
            if (!image) return;
            await image.$ready();
            image.$rotate((Math.PI / 180) * degrees);
        },

        async zoom(delta) {
            const image = this.cropper?.getCropperImage();
            if (!image) return;
            await image.$ready();
            image.$zoom(delta);
        },

        async reset() {
            const image = this.cropper?.getCropperImage();
            const selection = this.cropper?.getCropperSelection();
            if (!image || !selection) return;
            await image.$ready();
            image.$resetTransform();
            image.$center(image.initialFit || 'contain');
            selection.$reset();
        },

        clearCropper() {
            this.cropper?.destroy();
            this.cropper = null;
        },

        closeCropper() {
            this.clearCropper();
            const img = this.$refs.cropImg;
            if (img) img.removeAttribute('src');
            if (this.cropImage) URL.revokeObjectURL(this.cropImage);
            this.cropImage = null;
            this.pendingFile = null;
        },

        async confirmCrop() {
            const selection = this.cropper?.getCropperSelection();
            if (!selection) return;

            const canvas = await selection.$toCanvas({ width: AVATAR_CROP_SIZE, height: AVATAR_CROP_SIZE });
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));
            if (!blob) return;

            const name = (this.pendingFile?.name || 'avatar').replace(/\.[^.]+$/, '') + '.jpg';
            const file = new File([blob], name, { type: 'image/jpeg' });

            this.closeCropper();

            await prepareAndUpload({
                wire: this.$wire,
                property: 'avatar',
                file,
                maxDimension: AVATAR_CROP_SIZE,
                tooLargeMessage: this.$root.dataset.tooLargeMsg,
                onState: (state) => {
                    this.processing = state.processing;
                    this.uploading = state.uploading;
                },
                onUploaded: () => this.$wire.call('uploadAvatar'),
            });
        },

        init() {
            this.$watch('cropImage', (value) => {
                if (value) this.initCropper();
            });
        },
    }));
}

const COMPACT_CARDS_KEY = 'kanban.compactCards';

/*
 * Picker das tarefas de uma versao.
 *
 * Duas listas: a esquerda tem todas as tarefas (clicar so marca na linha,
 * nada reconstroi a lista) e a direita mostra as tarefas da versao. Os botoes
 * Adicionar/Remover aplicam o que estiver marcado e gravam uma unica vez.
 */
function registerVersionTaskPicker(Alpine) {
    Alpine.data('versionTaskPicker', (config = {}) => ({
        selected: (config.selected ?? []).map(String), // tarefas da versao
        original: [],               // selecao ao abrir a gestao, para o Voltar
        tasks: config.tasks ?? [],
        linked: config.linked ?? [], // ja vinculadas, inclusive arquivadas
        managing: false,            // direita mostra a lista de tarefas da versao

        init() {
            // O modal fica montado entre aberturas: as tarefas da versao vem do
            // servidor a cada abertura e somem ao fechar, senao a proxima
            // abertura (inclusive a de criar) herdaria a selecao anterior.
            // versionColumnId muda ao abrir e ao fechar, nos dois modos; o
            // editingVersionId so muda na edicao e deixava a criacao suja.
            this.$watch('$wire.versionColumnId', () => {
                const editing = this.$wire.editingVersionId !== null;
                this.selected = (editing ? (this.$wire.versionTaskIds ?? []) : []).map(String);
                this.original = [...this.selected];
                this.linked = editing ? (this.$wire.versionLinkedTasks ?? []) : [];
                this.managing = false;
            });
        },

        get groups() {
            const map = {}
            this.selected.forEach((id) => {
                const task = this.findTask(id)
                if (!task) return
                const type = task.type || 'Sem tipo'
                if (!map[type]) map[type] = { emoji: task.emoji || null, tasks: [] }
                map[type].tasks.push(task)
            })
            return Object.keys(map).sort().map((type) => ({ type, emoji: map[type].emoji, tasks: map[type].tasks }))
        },

        findTask(id) {
            const key = String(id)
            return this.tasks.find((task) => String(task.id) === key)
                ?? this.linked.find((task) => String(task.id) === key)
                ?? null
        },

        isSelected(id) {
            return this.selected.includes(String(id));
        },

        rows() {
            return Array.from(this.$refs.list?.querySelectorAll('[data-version-task]') ?? []);
        },

        /* Checkbox: cada clique alterna a tarefa na versao, so na tela. */
        toggle(id) {
            const value = String(id);
            const at = this.selected.indexOf(value);
            at === -1 ? this.selected.push(value) : this.selected.splice(at, 1);
        },

        /* Marca todas as tarefas da lista. */
        selectAll() {
            this.rows().forEach((row) => {
                const value = row.dataset.versionTask;
                if (!this.selected.includes(value)) this.selected.push(value);
            });
        },

        /* Desmarca as tarefas visiveis; arquivadas ja vinculadas ficam. */
        clear() {
            const visible = new Set(this.rows().map((row) => row.dataset.versionTask));
            this.selected = this.selected.filter((id) => !visible.has(id));
        },

        /* Troca a direita para a lista de tarefas da versao. */
        openManaging() {
            this.managing = true;
            this.original = [...this.selected];
        },

        /* Voltar: sai sem aplicar o que estava marcado. */
        closeManaging() {
            this.selected = [...this.original];
            this.managing = false;
        },

        /* Confirmar: aplica de uma vez o que ficou marcado. */
        confirm() {
            this.managing = false;
            this.original = [...this.selected];
            if (this.$wire.editingVersionId) {
                this.$wire.call('saveVersionTasks', this.selected.map(Number));
            }
        },
    }));
}

function registerCompactCards(Alpine) {
    Alpine.data('compactCards', () => ({
        on: false,

        init() {
            this.on = localStorage.getItem(COMPACT_CARDS_KEY) === '1';
            this.apply();
        },

        toggle() {
            this.on = !this.on;
            this.apply();
        },

        apply() {
            document.documentElement.classList.toggle('compact-cards', this.on);
            localStorage.setItem(COMPACT_CARDS_KEY, this.on ? '1' : '0');
        },
    }));
}

const THEME_KEY = 'kanban.theme';

function registerThemeToggle(Alpine) {
    Alpine.data('themeToggle', () => ({
        on: false,

        init() {
            // O <html> ja chegou com a classe do script inline do <head>. Aqui a
            // gente so le de volta para o botao refletir o estado real, em vez
            // de confiar no que foi persistido.
            this.on = document.documentElement.classList.contains('dark');
        },

        toggle() {
            this.on = !this.on;
            document.documentElement.classList.toggle('dark', this.on);
            localStorage.setItem(THEME_KEY, this.on ? 'dark' : 'light');
        },
    }));
}

function registerAlpineData(Alpine) {
    registerToasts(Alpine);
    registerCustomSelect(Alpine);
    registerDatePicker(Alpine);
    registerKanbanDrag(Alpine);
    registerAttachmentUpload(Alpine);
    registerAvatarUpload(Alpine);
    registerWallpaperUpload(Alpine);
    registerConfirm(Alpine);
    registerLightbox(Alpine);
    registerMarkdown(Alpine);
    registerModalScroll(Alpine);
    registerCompactCards(Alpine);
    registerVersionTaskPicker(Alpine);
    registerThemeToggle(Alpine);
}

refreshIcons();

document.addEventListener('livewire:init', () => refreshIcons());
document.addEventListener('livewire:update', () => refreshIcons());
document.addEventListener('livewire:navigated', () => refreshIcons());
document.addEventListener('alpine:initialized', () => refreshIcons());

window.addEventListener('livewire:init', () => {
    let commentPositions = new Map();

    Livewire.hook('morphed', () => document.dispatchEvent(new Event('livewire:morphed')));

    Livewire.hook('morph', () => {
        commentPositions = new Map(
            [...document.querySelectorAll('li[wire\\:key^="comment-"]')]
                .map((li) => [li.getAttribute('wire:key'), li.getBoundingClientRect().top]),
        );
    });

    Livewire.hook('morph.added', ({ el }) => {
        if (!el.matches('li[wire\\:key^="comment-"]')) return;

        const list = el.closest('ul');

        requestAnimationFrame(() => {
            if (list && commentPositions.size > 0) {
                for (const li of [...list.children]) {
                    if (li === el) continue;
                    const from = commentPositions.get(li.getAttribute('wire:key'));
                    if (from === undefined) continue;
                    const delta = li.getBoundingClientRect().top - from;
                    if (delta === 0) continue;
                    li.style.transition = 'none';
                    li.style.transform = `translateY(${-delta}px)`;
                    void li.offsetHeight;
                    li.style.transition = 'transform 0.55s cubic-bezier(0.16, 1, 0.3, 1)';
                    li.style.transform = 'translateY(0)';
                    li.addEventListener('transitionend', () => {
                        li.style.transition = '';
                        li.style.transform = '';
                    }, { once: true });
                }
            }
        });

        requestAnimationFrame(() => el.classList.add('comment-enter'));
    });
});

registerUrlSync();

new MutationObserver((mutations) => {
    if (mutationsNeedIconRefresh(mutations)) queueRefreshIcons();
})
    .observe(document.documentElement, { childList: true, subtree: true });

if (window.Alpine) {
    registerAlpineData(window.Alpine);
}

document.addEventListener('alpine:init', () => registerAlpineData(window.Alpine));
