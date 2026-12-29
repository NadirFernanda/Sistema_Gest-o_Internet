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
        filtroDiasWrap: { ...element(), hidden: true },
        btnLimparFiltros: element(),
    };
    const requests = [];
    const expired = Array.from({ length: 200 }, (_, index) => ({
        id: index + 1, nome: `Vencido ${index + 1}`, estado: 'Suspenso',
        diasRestantes: -20, cliente: { nome: `Cliente ${index + 1}` },
    }));
    const active = [{
        id: 201, nome: 'Plano Ativo', estado: 'Ativo',
        diasRestantes: 20, dataRenovacao: '2027-01-18', cliente: { nome: 'Zeta' },
    }, {
        id: 202, nome: 'Plano Divergente', estado: 'Ativo',
        diasRestantes: -116, dataRenovacao: '2026-09-04', cliente: { nome: 'Yara' },
    }, {
        id: 203, nome: 'Plano sem Data', estado: 'Ativo',
        diasRestantes: null, dataRenovacao: null, cliente: { nome: 'Xavier' },
    }];
    const otherStates = ['Em aviso', 'Suspenso', 'Cancelado', 'Site', 'Agente Autorizado'];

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
            const state = new URL(url, 'https://example.test').searchParams.get('estado');
            const data = state === 'Ativo' ? active : otherStates.includes(state)
                ? [{ id: 300 + otherStates.indexOf(state), nome: `Plano ${state}`, estado: state,
                    diasRestantes: state === 'Cancelado' ? -20 : 10,
                    dataRenovacao: state === 'Cancelado' ? '2026-12-01' : '2027-01-08',
                    cliente: { nome: 'Cliente Estado' } }]
                : expired;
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
    assert.match(elements.planosLista.innerHTML, /<article class="plan-card status-green" data-id="202">/);
    assert.doesNotMatch(elements.planosLista.innerHTML, /plan-card status-expired/);
    assert.match(elements.planosLista.innerHTML, /Estado registado: Ativo/);
    assert.match(elements.planosLista.innerHTML, /Próxima renovação: 18\/01\/2027/);
    assert.match(elements.planosLista.innerHTML, /Data de renovação no sistema: 04\/09\/2026/);
    assert.match(elements.planosLista.innerHTML, /Próxima renovação: por definir/);
    assert.doesNotMatch(elements.planosLista.innerHTML, /Estado ativo com renovação vencida|badge-danger|plan-state-warning/);
    assert.doesNotMatch(elements.planosLista.innerHTML, /Vencido 1/);

    elements.filtroVencimento.value = 'vigente';
    elements.filtroVencimento.listeners.change();
    await new Promise(setImmediate);
    assert.match(elements.planosLista.innerHTML, /Plano Ativo/);
    assert.doesNotMatch(elements.planosLista.innerHTML, /Plano Divergente/);

    elements.filtroVencimento.value = '';
    for (const state of otherStates) {
        elements.filtroEstado.value = state;
        elements.filtroEstado.listeners.change();
        await new Promise(setImmediate);
        assert.equal(new URL(requests.at(-1), 'https://example.test').searchParams.get('estado'), state);
        assert.match(elements.planosLista.innerHTML, new RegExp(`Plano ${state}`));
        const expectedClass = {
            'Em aviso': 'status-yellow', Suspenso: 'status-red', Cancelado: 'status-archived',
        }[state];
        if (expectedClass) assert.match(elements.planosLista.innerHTML, new RegExp(`plan-card ${expectedClass}`));
        else assert.doesNotMatch(elements.planosLista.innerHTML, /plan-card status-(?:green|yellow|red|archived)/);
        if (state === 'Cancelado') assert.doesNotMatch(elements.planosLista.innerHTML, /Data de renovação registada/);
    }

    elements.filtroEstado.value = 'Cancelado';
    elements.filtroEstado.listeners.change();
    await new Promise(setImmediate);
    elements.filtroVencimento.value = 'vencido';
    elements.filtroVencimento.listeners.change();
    await new Promise(setImmediate);
    assert.doesNotMatch(elements.planosLista.innerHTML, /Plano Cancelado/);

    elements.filtroVencimento.value = 'avencer';
    elements.filtroVencimento.listeners.change();
    await new Promise(setImmediate);
    assert.equal(elements.filtroDiasWrap.hidden, false);

    elements.btnLimparFiltros.listeners.click();
    await new Promise(setImmediate);
    assert.equal(elements.filtroDiasWrap.hidden, true);
    assert.equal(new URL(requests.at(-1), 'https://example.test').searchParams.has('estado'), false);
});
