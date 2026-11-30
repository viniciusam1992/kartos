import assert from 'node:assert/strict';
import test from 'node:test';

import { monthCells } from '../../resources/js/calendar.js';

// coluna do dia 1 (0 = domingo), igual ao cabecalho do seletor de data
test('o dia 1 cai na coluna do dia da semana correto', () => {
    assert.equal(monthCells(2026, 9).findIndex((c) => c !== null), 4); // 01/10/2026 = quinta
    assert.equal(monthCells(2026, 5).findIndex((c) => c !== null), 1); // 01/06/2026 = segunda
    assert.equal(monthCells(2026, 2).findIndex((c) => c !== null), 0); // 01/03/2026 = domingo
    assert.equal(monthCells(2024, 1).findIndex((c) => c !== null), 4); // 01/02/2024 = quinta
});

test('o grid traz todos os dias do mes em semanas completas', () => {
    const cells = monthCells(2026, 9);

    assert.equal(cells.filter((c) => c !== null).length, 31);
    assert.equal(cells.length % 7, 0);
    assert.equal(cells[4].iso, '2026-10-01');
    assert.equal(cells[4].day, 1);
});

test('marca o dia de hoje', () => {
    const dias = monthCells(2026, 9, '2026-10-15').filter((c) => c !== null);

    assert.equal(dias.find((c) => c.iso === '2026-10-15').today, true);
    assert.equal(dias.find((c) => c.iso === '2026-10-16').today, false);
});
