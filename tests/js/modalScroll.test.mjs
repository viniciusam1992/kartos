import assert from 'node:assert/strict';
import test from 'node:test';

import { registerModalScroll } from '../../resources/js/modalScroll.js';

globalThis.window = { addEventListener() {}, dispatchEvent() {} };

function criarModalScroll(openStates, wire) {
    let fabrica;
    registerModalScroll({ data: (nome, factory) => { fabrica = factory; } });
    const modal = fabrica(openStates);
    modal.$wire = wire;
    return modal;
}

function comWatchers(modal) {
    const watchers = {};
    modal.$watch = (expr, callback) => { watchers[expr] = callback; };
    modal.$nextTick = (callback) => callback();
    modal.$el = { querySelectorAll: () => [] };
    modal.init();
    return watchers;
}

test('nao liga o loading quando o modal ja recebeu o dado', () => {
    const modal = criarModalScroll(['$wire.editingCardId', '$wire.creatingColumnId'], {
        editingCardId: null,
        creatingColumnId: 7,
    });

    modal.startOpening();

    assert.equal(modal.opening, false);
});

test('liga o loading enquanto o dado nao chega', () => {
    const modal = criarModalScroll(['$wire.editingCardId'], { editingCardId: null });

    modal.startOpening();
    assert.equal(modal.opening, true);

    modal.finishOpening();
    assert.equal(modal.opening, false);
});

test('o estado de abertura que muda encerra o loading', () => {
    const modal = criarModalScroll(['$wire.editingCardId', '$wire.creatingColumnId'], {
        editingCardId: null,
        creatingColumnId: null,
    });
    const watchers = comWatchers(modal);

    modal.startOpening();
    assert.equal(modal.opening, true);

    watchers['$wire.creatingColumnId'](7);
    assert.equal(modal.opening, false);
});

test('o cliente fecha o modal sem esperar o servidor', () => {
    const modal = criarModalScroll(['$wire.showListModal'], { showListModal: true });

    modal.hideModal();

    assert.equal(modal.fechado, true);
    assert.equal(modal.opening, false);
});

test('reabrir limpa o fechamento anterior', () => {
    const modal = criarModalScroll(['$wire.showListModal'], { showListModal: false });

    modal.hideModal();
    modal.showModal();

    assert.equal(modal.fechado, false);
    assert.equal(modal.opening, true);
});
