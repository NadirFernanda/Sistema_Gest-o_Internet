import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';

const roots = [
    'app', 'resources', 'public/css', 'public/js',
    'loja/app', 'loja/resources', 'loja/public/css', 'loja/public/js',
];
const iconCss = readFileSync('node_modules/bootstrap-icons/font/bootstrap-icons.css', 'utf8');
const problems = [];
const glyph = /[\u2600-\u27bf\u{1f300}-\u{1faff}]|\p{Extended_Pictographic}/gu;
const escapedGlyph = /\\u(?:d[89ab][0-9a-f]{2}\\u[dcef][0-9a-f]{2}|23[0-9a-f]{2}|26[0-9a-f]{2}|27[0-9a-f]{2}|2b[0-9a-f]{2})/i;
const entity = /&#(?:x([0-9a-f]+)|([0-9]+));/gi;
const icon = /\bbi-([a-z][a-z0-9-]+)/g;

function check(path) {
    const content = readFileSync(path, 'utf8');
    const hasGlyph = [...content.matchAll(glyph)].some(([char]) => char !== '©' && char !== '®');
    if (hasGlyph || escapedGlyph.test(content)) problems.push(`${path}: símbolo ou emoji fora da biblioteca`);
    for (const match of content.matchAll(entity)) {
        const code = Number.parseInt(match[1] || match[2], match[1] ? 16 : 10);
        if (code > 0x10ffff) continue;
        const char = String.fromCodePoint(code);
        if (char !== '©' && char !== '®' && [...char.matchAll(glyph)].length) problems.push(`${path}: entidade numérica de emoji`);
    }
    for (const match of content.matchAll(icon)) {
        if (!iconCss.includes(`.bi-${match[1]}::before`)) problems.push(`${path}: ícone desconhecido bi-${match[1]}`);
    }
}

function walk(dir) {
    for (const entry of readdirSync(dir, { withFileTypes: true })) {
        const path = join(dir, entry.name);
        if (entry.isDirectory()) {
            if (!['node_modules', 'vendor', 'build'].includes(entry.name)) walk(path);
        } else if (/\.(?:php|js|css)$/.test(entry.name) && !entry.name.endsWith('.min.js')) {
            check(path);
        }
    }
}

for (const root of roots) walk(root);
if (problems.length) {
    console.error(problems.join('\n'));
    process.exitCode = 1;
} else {
    console.log('Ícones válidos e sem emojis no sistema e na loja.');
}
