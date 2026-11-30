/**
 * Confere que todo data-lucide das views tem entrada em resources/js/icons.js e
 * vice-versa. Roda no prebuild: sem isso, icone fora do mapa nao renderiza e
 * ninguem ve nada, porque o createIcons so ignora o elemento.
 *
 * --write regera o mapa a partir das views.
 *
 * As duas direcoes (view -> mapa e mapa -> view) sao calculadas a partir da
 * mesma lista de nomes, mas nao da mesma regex: um erro de extracao que se
 * confirmasse sozinho ja custou um icone quebrado em producao.
 */
import { readFileSync, readdirSync, writeFileSync, statSync } from 'fs';
import { join } from 'path';

const VIEWS = 'resources/views';
const MAP = 'resources/js/icons.js';

const HEADER = `import {
%IMPORTS%
} from 'lucide';

/* So os icones realmente usados nas views. Importar o conjunto inteiro
   (\`import { icons }\`) trazia 1838 icones e ~429KB minificados, cerca de 70%
   do bundle principal, e era o que atrasava o createIcons() no load.
   Novo icone no Blade ou vindo do PHP precisa entrar aqui: o refreshIcons()
   em app.js reclama de qualquer [data-lucide] que sobrar sem substituido.
   Gerado por: npm run check:icons -- --write */
export const icons = {
%BODY%
};
`;

const pascal = (name) =>
    name.split(/[-_]/).map((p) => p.slice(0, 1).toUpperCase() + p.slice(1)).join('');

function* bladeFiles(dir) {
    for (const entry of readdirSync(dir)) {
        const path = join(dir, entry);
        if (statSync(path).isDirectory()) yield* bladeFiles(path);
        else if (entry.endsWith('.blade.php')) yield path;
    }
}

/**
 * Nomes de icone sao literais. Formas usadas no projeto:
 *   data-lucide="calendar"                    literal puro
 *   data-lucide="{{ $x ? 'a' : 'b' }}"        literais dentro do Blade
 *   $notificationIcon = 'at-sign';             atribuicao direta no PHP do Blade
 *   $ruleIcon = match (true) { ... => 'x' }    arms do match
 *
 * Indexacao de array ($x['chave']) nao e nome de icone, entao o trecho entre
 * colchetes sai antes de procurar literal. Cuidado com a atribuicao direta:
 * quem captura com `$var\s*=\s*(...);` ja comeu o `=`, entao o bloco interno
 * comeca no valor e nao tem `=` para casar.
 */
function namesInBlade(src) {
    const found = new Set();
    // Dois cuidados com Set.prototype.add: ele aceita UM argumento (nao e
    // variadico como push, entao add(...lista) adiciona so o primeiro item e
    // descarta o resto) e add() sem argumento insere `undefined`. Como varios
    // trechos abaixo trabalham com listas possivelmente vazias ou com varios
    // literais (ex.: data-lucide="{{ $a ? 'x' : 'y' }}"), iterar aqui evita
    // perder icones e evita um `undefined` fantasma que fazia o proprio check
    // se declarar quebrado. Nunca chamar found.add() direto de uma lista.
    const addAll = (values) => { for (const value of values) found.add(value); };
    const literals = (s) => [...s.replace(/\[[^\]]*\]/g, '').matchAll(/'([a-z0-9_-]+)'/g)].map((m) => m[1]);

    for (const [, value] of src.matchAll(/data-lucide="([^"]*)"/g)) {
        if (/^[a-z0-9_-]+$/.test(value)) found.add(value);
        else addAll(literals(value));
    }

    for (const [, expr] of src.matchAll(/\$notificationIcon\s*=\s*([^;\n]+);/g)) {
        const trimmed = expr.trim();
        if (/^'([a-z0-9_-]+)'$/.test(trimmed)) found.add(trimmed.slice(1, -1));
        else addAll([...trimmed.matchAll(/[?:]\s*'([a-z0-9_-]+)'/g)].map((m) => m[1]));
    }

    for (const [, block] of src.matchAll(/\$ruleIcon\s*=\s*match[^;]*\{(.*?)\};/gs)) {
        addAll([...block.matchAll(/=>\s*'([a-z0-9_-]+)'/g)].map((m) => m[1]));
    }

    return found;
}

const used = new Set();
for (const file of bladeFiles(VIEWS)) {
    for (const name of namesInBlade(readFileSync(file, 'utf8'))) used.add(name);
}

const expected = [...new Set([...used].map(pascal))].sort();
const mapped = new Set(
    [...readFileSync(MAP, 'utf8').matchAll(/^    ([A-Z]\w*),?$/gm)].map((m) => m[1])
);

const missing = expected.filter((k) => !mapped.has(k));
const unused = [...mapped].filter((k) => !expected.includes(k)).sort();

console.log(`icones usados nas views: ${used.size}`);
console.log(`entradas em ${MAP}:      ${mapped.size}`);

if (process.argv.includes('--write')) {
    writeFileSync(
        MAP,
        HEADER.replace('%IMPORTS%', expected.map((k) => `    ${k},`).join('\n')).replace(
            '%BODY%',
            `    ${expected.join(', ')},`
        )
    );
    console.log(`\nmapa regerado com ${expected.length} icones`);
    process.exit(0);
}

let failed = false;
if (missing.length) {
    failed = true;
    console.error(`\nAUSENTES no mapa (nao vao renderizar): ${missing.join(', ')}`);
}
if (unused.length) {
    failed = true;
    console.error(`\nNO MAPA sem uso (peso morto): ${unused.join(', ')}`);
}
if (failed) {
    console.error('\nCorrigindo com: npm run check:icons -- --write');
    process.exit(1);
}
console.log('ok');
