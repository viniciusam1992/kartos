import assert from 'node:assert/strict';
import test from 'node:test';

import { registerLightbox } from '../../resources/js/lightbox.js';

function criarLightbox(img) {
    let loja;
    registerLightbox({ store: (nome, valor) => { loja = valor; } });
    globalThis.document = { querySelector: () => img };
    return loja;
}

// imagem de 400x300 com o canto superior esquerdo em (100, 50)
function imagem() {
    return {
        offsetParent: { getBoundingClientRect: () => ({ left: 0, top: 0 }) },
        offsetLeft: 100,
        offsetTop: 50,
        offsetWidth: 400,
        offsetHeight: 300,
    };
}

// ponto da imagem (sem zoom) sob uma posicao da tela
function pontoLocal(loja, center, x, y) {
    return {
        x: (x - center.x - loja.pan.x) / loja.zoom,
        y: (y - center.y - loja.pan.y) / loja.zoom,
    };
}

test('o zoom mantem o ponto sob o cursor', () => {
    const loja = criarLightbox(imagem());
    const center = { x: 300, y: 200 };
    const mouse = { clientX: 380, clientY: 200 };

    const antes = pontoLocal(loja, center, mouse.clientX, mouse.clientY);

    loja.zoomBy(2, mouse);

    assert.equal(loja.zoom, 2);
    assert.deepEqual(pontoLocal(loja, center, mouse.clientX, mouse.clientY), antes);
});

test('sem cursor o zoom acontece no centro da imagem', () => {
    const loja = criarLightbox(imagem());

    loja.zoomBy(2);

    assert.equal(loja.zoom, 2);
    assert.deepEqual(loja.pan, { x: 0, y: 0 });
});

test('voltar para 1x limpa o deslocamento', () => {
    const loja = criarLightbox(imagem());

    loja.zoomBy(2, { clientX: 380, clientY: 200 });
    loja.zoomBy(0.5, { clientX: 380, clientY: 200 });

    assert.equal(loja.zoom, 1);
    assert.deepEqual(loja.pan, { x: 0, y: 0 });
});

test('navegar reinicia a animacao da midia', () => {
    let loja;
    registerLightbox({ store: (nome, valor) => { loja = valor; } });

    const media = { style: {}, offsetWidth: 10 };
    let frames = [];
    globalThis.document = { querySelector: () => null, querySelectorAll: () => [media] };
    globalThis.requestAnimationFrame = (fn) => frames.push(fn);

    loja.items = [{ url: 'a' }, { url: 'b' }];
    loja.index = 0;
    loja.next();

    assert.equal(loja.index, 1);
    assert.equal(frames.length, 1);

    media.style.animation = 'lightbox-in';
    frames[0]();

    assert.equal(media.style.animation, '');

    delete globalThis.requestAnimationFrame;
});
