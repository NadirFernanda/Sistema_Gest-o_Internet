import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import vm from 'node:vm';

function element(value = '') {
    return {
        value,
        style: {},
        listeners: {},
        addEventListener(type, listener) { this.listeners[type] = listener; },
        querySelectorAll() { return []; },
    };
}

test('plan state filter requests the server and restores the colour classes', async () => {
    const source = readFileSync(new URL('../../resources/js/planos.js', import.meta.url), 'utf8');
    const start = source.indexOf('    // Carregamento + filtragem de planos');
    const end = source.indexOf('    // Auto-open create form', start);
    assert.ok(start >= 0 && end > start);

    const elements = {
        buscaPlanos: element(),
        planosLista: element(),
        filtroEstado: element(),
        filtroTipo: element(),
        filtroVencimento: element(),
        filtroDias: element('5'),
        btnLimparFiltros: element(),
    };
    const requests = [];
    const expired = Array.from({ length: 200 }, (_, index) => ({
        id: index + 1, nome: `Vencido ${index + 1}`, estado: 'Suspenso',
        diasRestantes: -20, cliente: { nome: `Cliente ${index + 1}` },
    }));
    const active = [{
        id: 201, nome: 'Plano Ativo', estado: 'Ativo',
        diasRestantes: 20, cliente: { nome: 'Zeta' },
    }, {
        id: 202, nome: 'Plano Divergente', estado: 'Ativo',
        diasRestantes: -116, cliente: { nome: 'Yara' },
    }];

    const context = {
        URLSearchParams,
        csrfToken: '',
        window: { planosConfig: { planosApi: '/planos-json', planosCreateRoute: '/planos/create' } },
        document: {
            getElementById(id) { return elements[id] || null; },
            querySelector() { return null; },
            querySelectorAll() { return []; },
        },
        fetch(url) {
            requests.push(url);
            const data = new URL(url, 'https://example.test').searchParams.get('estado') === 'Ativo' ? active : expired;
            return Promise.resolve({ ok: true, json: () => Promise.resolve(data) });
        },
        setTimeout,
        clearTimeout,
    };

    vm.runInNewContext(source.slice(start, end), context);
    await new Promise(setImmediate);
    assert.match(elements.planosLista.innerHTML, /Vencido 1/);

    elements.filtroEstado.value = 'Ativo';
    elements.filtroEstado.listeners.change();
    await new Promise(setImmediate);

    assert.equal(new URL(requests.at(-1), 'https://example.test').searchParams.get('estado'), 'Ativo');
    assert.match(elements.planosLista.innerHTML, /plan-card status-green/);
    assert.match(elements.planosLista.innerHTML, /plan-state--ativo/);
    assert.match(elements.planosLista.innerHTML, /Plano Ativo/);
    assert.match(elements.planosLista.innerHTML, /plan-card status-expired/);
    assert.match(elements.planosLista.innerHTML, /Estado registado: Ativo/);
    assert.match(elements.planosLista.innerHTML, /Renovação vencida há 116 dia\(s\)/);
    assert.match(elements.planosLista.innerHTML, /Estado ativo com renovação vencida/);
    assert.doesNotMatch(elements.planosLista.innerHTML, /Vencido 1/);

    elements.btnLimparFiltros.listeners.click();
    await new Promise(setImmediate);
    assert.equal(new URL(requests.at(-1), 'https://example.test').searchParams.has('estado'), false);
});
