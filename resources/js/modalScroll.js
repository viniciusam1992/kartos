export function registerModalScroll(Alpine) {
    Alpine.data('modalScroll', (openStates = []) => ({
        opening: false,
        // O cliente pode fechar o modal antes da resposta do servidor: o modal
        // some na hora e o servidor so confirma o estado depois.
        fechado: false,
        _openingTimer: null,
        init() {
            const top = () => this.$nextTick(() => this.$el.querySelectorAll('.modal-scroll').forEach((el) => (el.scrollTop = 0)))
            openStates.forEach((expr) => this.$watch(expr, top))

            // O overlay de loading cobre a espera pelo dado. Quando o estado de
            // abertura muda, o dado ja chegou: nao ha mais o que carregar.
            // No link direto o estado já nasce aberto: encerra o loading também.
            if (this.aberto()) this.finishOpening()
            openStates.forEach((expr) => this.$watch(expr, (value) => {
                if (value && typeof this.finishOpening === 'function') this.finishOpening()
            }))

            if (openStates.includes('$wire.editingCardId')) {
                this.$watch('$wire.editingCardId', (id) => {
                    if (!id) window.dispatchEvent(new CustomEvent('kanban:close-date-pickers'))
                })
                if (!window.__cardModalEscHandler) {
                    window.__cardModalEscHandler = (e) => {
                        if (e.key !== 'Escape') return
                        if (Alpine.store('lightbox')?.open) return
                        const el = document.querySelector('[data-card-modal]')
                        const wrap = el && el.closest('[wire\\:id]')
                        const comp = wrap && window.Livewire?.find(wrap.getAttribute('wire:id'))
                        const data = el && Alpine.$data(el)
                        if (data && !data.opening && !data.aberto()) return
                        data?.finishOpening?.()
                        // Nao zerar editingCardId/creatingColumnId aqui: eles entram
                        // nos updates antes da call e o persistCardChanges() desiste
                        // com o modal ja fechado, perdendo a descricao.
                        comp?.call('closeCardModal')
                    }
                    window.addEventListener('keydown', window.__cardModalEscHandler, true)
                }
            }
        },
        startOpening() {
            this.fechado = false
            if (this.aberto()) { this.finishOpening(); return }
            this.opening = true
            clearTimeout(this._openingTimer)
            this._openingTimer = setTimeout(() => { this.opening = false }, 5000)
        },
        showModal() {
            this.fechado = false
            this.startOpening()
        },
        hideModal() {
            this.fechado = true
            this.finishOpening()
        },
        // Esc fecha o modal, mas nao quando um <x-select> esta aberto: o
        // primeiro Esc deve fechar so a lista e preservar o formulario.
        closeOnEscape(method) {
            if ([...document.querySelectorAll('.select-menu')].some((el) => el.offsetParent !== null)) return
            this.finishOpening()
            if (method) this.$wire[method]?.()
        },
        aberto() {
            return openStates.some((expr) => !!this.$wire?.[expr.replace('$wire.', '')])
        },
        finishOpening() {
            this.opening = false
            clearTimeout(this._openingTimer)
        },
    }))
}
