import assert from 'node:assert/strict';
import test from 'node:test';

import { renderMarkdown } from '../../resources/js/markdown.js';

test('bloco de codigo em uma linha vira um bloco com o conteudo', () => {
    assert.equal(
        renderMarkdown('``` const a = 1; ```'),
        '<pre><code>const a = 1;</code></pre>',
    );
});

test('bloco de codigo em uma linha nao engole o texto seguinte', () => {
    assert.equal(
        renderMarkdown('Antes\n\n``` const a = 1; ```\n\nDepois'),
        '<p>Antes</p><pre><code>const a = 1;</code></pre><p>Depois</p>',
    );
});

test('bloco de codigo multilinha segue funcionando', () => {
    assert.equal(
        renderMarkdown('```\nconst a = 1;\n```'),
        '<pre><code>const a = 1;</code></pre>',
    );
    assert.equal(
        renderMarkdown('```js\nconst a = 1;\n```'),
        '<pre><code class="language-js">const a = 1;</code></pre>',
    );
});

test('cerca sem conteudo na mesma linha nao vira bloco de uma linha', () => {
    assert.equal(renderMarkdown('```\nconst a = 1;'), '<pre><code>const a = 1;</code></pre>');
});
