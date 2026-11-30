export function registerLightbox(Alpine) {
    Alpine.store('lightbox', {
        open: false,
        items: [],
        index: 0,
        zoom: 1,
        pan: { x: 0, y: 0 },
        drag: null,

        openLightbox(items, index) {
            this.items = items;
            this.index = index;
            this.open = true;
            this.resetZoom();
        },

        close() {
            this.open = false;
            this.items = [];
            this.index = 0;
            this.resetZoom();
        },

        next() {
            if (this.items.length > 1) {
                this.index = (this.index + 1) % this.items.length;
                this.resetZoom();
                this.replayMediaAnimation();
            }
        },

        prev() {
            if (this.items.length > 1) {
                this.index = (this.index - 1 + this.items.length) % this.items.length;
                this.resetZoom();
                this.replayMediaAnimation();
            }
        },

        // A midia e o mesmo no com o :src trocado, entao a animacao CSS de
        // entrada nao roda de novo sozinha ao navegar.
        replayMediaAnimation() {
            if (typeof document === 'undefined' || typeof document.querySelectorAll !== 'function') return;
            if (typeof requestAnimationFrame !== 'function') return;

            requestAnimationFrame(() => {
                document.querySelectorAll('.lightbox-media').forEach((el) => {
                    el.style.animation = 'none';
                    void el.offsetWidth;
                    el.style.animation = '';
                });
            });
        },

        get current() {
            return this.items[this.index] || null;
        },

        get zoomed() {
            return this.zoom > 1;
        },

        get canZoomIn() {
            return this.zoom < 5;
        },

        get canZoomOut() {
            return this.zoom > 1;
        },

        resetZoom() {
            this.zoom = 1;
            this.pan = { x: 0, y: 0 };
            this.drag = null;
        },

        zoomBy(factor, event) {
            const zoom = Math.min(5, Math.max(1, +(this.zoom * factor).toFixed(2)));
            this.zoomTo(zoom, event);
        },

        zoomIn() {
            this.zoomBy(1.5);
        },

        zoomOut() {
            this.zoomBy(1 / 1.5);
        },

        toggleZoom(event) {
            this.zoomTo(this.zoomed ? 1 : 2.5, event);
        },

        // Zoom ancorado no cursor: o ponto da imagem sob o mouse continua
        // sob o mouse. O centro e lido do layout (sem a transform), senao uma
        // animacao em curso faria o calculo usar a posicao antiga.
        zoomTo(zoom, event) {
            const from = this.zoom;
            const to = Math.min(5, Math.max(1, zoom));
            if (from === to) return;

            const center = this.layoutCenter();
            if (center) {
                const x = event && typeof event.clientX === 'number' ? event.clientX : center.x;
                const y = event && typeof event.clientY === 'number' ? event.clientY : center.y;
                const factor = (from - to) / from;
                this.pan = {
                    x: this.pan.x + factor * (x - center.x - this.pan.x),
                    y: this.pan.y + factor * (y - center.y - this.pan.y),
                };
            }

            this.zoom = to;
            if (to <= 1) this.pan = { x: 0, y: 0 };
        },

        mediaElement() {
            return document.querySelector('img.lightbox-media');
        },

        layoutCenter() {
            const img = this.mediaElement();
            if (!img) return null;

            const parent = img.offsetParent;
            const rect = parent ? parent.getBoundingClientRect() : img.getBoundingClientRect();

            return {
                x: rect.left + img.offsetLeft + img.offsetWidth / 2,
                y: rect.top + img.offsetTop + img.offsetHeight / 2,
            };
        },

        mediaStyle() {
            if (this.current?.kind !== 'image') return '';

            const move = this.zoomed ? ` translate(${this.pan.x}px, ${this.pan.y}px)` : '';
            const ease = this.drag ? '' : 'transition: transform 120ms ease-out;';

            return `${ease}transform:${move} scale(${this.zoom});`;
        },

        startPan(event) {
            if (!this.zoomed) return;
            this.drag = { x: event.clientX - this.pan.x, y: event.clientY - this.pan.y };
        },

        movePan(event) {
            if (!this.drag) return;
            this.pan = { x: event.clientX - this.drag.x, y: event.clientY - this.drag.y };
        },

        endPan() {
            this.drag = null;
        },
    });
}
