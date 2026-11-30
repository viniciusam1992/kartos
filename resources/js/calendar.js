const pad2 = (n) => String(n).padStart(2, '0');

// Celulas do mes para o seletor de data. A semana comeca no domingo (igual ao
// cabecalho), entao o dia 1 fica na coluna getDay() (0 = domingo).
export function monthCells(year, month, todayIso = null) {
    const lead = new Date(year, month, 1).getDay();
    const days = new Date(year, month + 1, 0).getDate();
    const cells = [];
    for (let i = 0; i < lead; i += 1) cells.push(null);
    for (let day = 1; day <= days; day += 1) {
        const iso = `${year}-${pad2(month + 1)}-${pad2(day)}`;
        cells.push({ iso, day, today: iso === todayIso });
    }
    while (cells.length % 7 !== 0) cells.push(null);
    return cells;
}
