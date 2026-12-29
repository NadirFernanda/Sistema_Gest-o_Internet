@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

@section('content')
<div class="estoque-container-moderna mkt-page">

    @include('layouts.partials.clientes-hero', [
        'title'    => 'MikroTik',
        'subtitle' => 'Gestão de sites e utilizadores PPPoE',
    ])

    <div class="mkt-filters">
    {{-- ── Barra de pesquisa e filtros (acima dos botões) ── --}}
    <div class="mkt-filter-row">

        {{-- Pesquisa por nome / username --}}
        <div class="mkt-search">
            <i class="bi bi-search mkt-search__icon" aria-hidden="true"></i>
            <input type="text" id="clienteSearch"
                placeholder="Pesquisar cliente ou username MikroTik…"
                value="{{ $search }}"
                autocomplete="off"
                class="mkt-search__input">
            @if($search)
            <button onclick="limparPesquisa()" title="Limpar pesquisa"
                class="mkt-search__clear"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            @endif
        </div>

        {{-- Filtro por estado --}}
        <select id="estadoFiltro" onchange="aplicarFiltroEstado(this.value)"
            >
            <option value=""           {{ $estadoFiltro === ''               ? 'selected' : '' }}>Todos os estados</option>
            <option value="Ativo"      {{ $estadoFiltro === 'Ativo'          ? 'selected' : '' }}>Activo</option>
            <option value="Em aviso"   {{ $estadoFiltro === 'Em aviso'       ? 'selected' : '' }}>Em aviso</option>
            <option value="Suspenso"   {{ $estadoFiltro === 'Suspenso'       ? 'selected' : '' }}>Suspenso</option>
            <option value="Cancelado"  {{ $estadoFiltro === 'Cancelado'      ? 'selected' : '' }}>Cancelado</option>
            <option value="nao_sincronizado" {{ $estadoFiltro === 'nao_sincronizado' ? 'selected' : '' }}>Não sincronizado</option>
        </select>

    </div>

    {{-- ── Linha 2: site picker ── --}}
    <div class="mkt-filter-row">

        {{-- Dropdown pesquisável de sites --}}
        <div class="site-picker" id="sitePicker">
            <input type="text" class="site-picker__input" id="sitePickerInput" readonly
                placeholder="— Selecionar site —"
                value="{{ $selectedSite ? $selectedSite->nome : '' }}"
                autocomplete="off">
            <div class="site-picker__dropdown" id="siteDropdown">
                <input type="text" class="site-picker__search" id="siteSearch" placeholder="Pesquisar site…">
                <div class="site-picker__list" id="siteList">
                    @foreach($sites as $site)
                    <div class="site-picker__item {{ $selectedSiteId == $site->id ? 'active' : '' }}"
                        data-id="{{ $site->id }}"
                        data-name="{{ $site->nome }}"
                        data-loc="{{ $site->localizacao }}"
                        data-host="{{ $site->host }}"
                        data-port="{{ $site->port }}"
                        data-clients="{{ $site->clientes_count }}"
                        data-active="{{ $site->active ? '1' : '0' }}">
                        <span class="dot {{ $site->active ? 'dot-on' : 'dot-off' }}"></span>
                        <span class="s-name">{{ $site->nome }}</span>
                        <span class="s-count">{{ $site->clientes_count }} cliente(s)</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <span class="mkt-pending">{{ $planosPending }} por sincronizar</span>
    </div>

    {{-- ── Linha 3: botões de acção ── --}}
    <div class="alertas-toolbar-actions">
        @unless(auth()->user()->isSocio())
        <button onclick="runSync(this)" class="btn btn-primary"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Sincronizar pendentes</button>
        @endunless
        @if($selectedSite)
        <a href="{{ route('mikrotik.export-pdf', ['site_id' => $selectedSiteId, 'search' => $search, 'estado' => $estadoFiltro]) }}" class="btn btn-export"><i class="bi bi-download" aria-hidden="true"></i> PDF</a>
        <a href="{{ route('mikrotik.export-excel', ['site_id' => $selectedSiteId, 'search' => $search, 'estado' => $estadoFiltro]) }}" class="btn btn-export"><i class="bi bi-download" aria-hidden="true"></i> Excel</a>
        <a href="{{ route('relatorios.site', $selectedSite) }}" class="btn btn-ghost">Relatório do site</a>
        @endif
        @unless(auth()->user()->isSocio())
        <a href="{{ route('mikrotik.diagnostico') }}" class="btn btn-ghost" title="Clientes com problemas de username PPPoE"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Diagnóstico</a>
        <a href="{{ route('mikrotik.sites.create') }}" class="btn btn-cta">+ Novo Site</a>
        @endunless
    </div>
    </div>

    <div id="syncResult"></div>

    {{-- ── Painel de detalhes do site seleccionado ── --}}
    <div class="site-detail {{ $selectedSite ? 'visible' : '' }}" id="siteDetail"
        @if($selectedSite)
        data-site-id="{{ $selectedSite->id }}"
        @endif>
        <div style="flex:1; min-width:0;">
            <div class="site-detail__name" id="detailName">{{ $selectedSite?->nome ?? '' }}</div>
            <div class="site-detail__loc" id="detailLoc">{{ $selectedSite?->localizacao ?? '' }}</div>
            <div class="site-detail__chips">
                <span class="chip chip-ip" id="detailIp">{{ $selectedSite ? $selectedSite->host.':'.$selectedSite->port : '' }}</span>
                <span class="chip chip-clients" id="detailClients">{{ $selectedSite ? $selectedSite->clientes_count.' cliente(s)' : '' }}</span>
                <span class="chip {{ $selectedSite?->active ? 'chip-active' : 'chip-inactive' }}" id="detailStatus">
                    {{ $selectedSite ? ($selectedSite->active ? 'Activo' : 'Inactivo') : '' }}
                </span>
            </div>
            <div class="site-detail__test-result" id="detailTestResult"></div>
        </div>
        <div class="site-detail__actions">
            <button onclick="testSelectedSite()" class="btn btn-ghost">Testar ligação</button>
            <button onclick="verPerfis(this)" class="btn btn-ghost">Ver perfis</button>
            <button id="detailSyncPendentesBtn" onclick="syncPendentesSite(this)" class="btn btn-primary">Sync pendentes</button>
            <a id="detailEditLink" href="#" class="btn btn-ghost">Editar</a>
        </div>
    </div>

    {{-- ── Tabela de planos ── --}}
    <div class="mkt-section">
        <div class="mkt-section-head">
            <h3>
                Planos MikroTik
                @if($selectedSite)
                    <span style="font-weight:400; color:#999; font-size:0.9rem;">— {{ $selectedSite->nome }}</span>
                @endif
            </h3>
            <span class="mkt-count-pill">{{ $clientes->total() }} registos</span>
        </div>

        <div class="mkt-table-card">
            <table class="mkt-table">
                <thead>
                    <tr>
                        <th class="col-n">#</th>
                        <th class="col-nm">Cliente</th>
                        <th class="col-si">Site</th>
                        <th class="col-pl">Plano</th>
                        <th class="col-user">Username MikroTik</th>
                        <th class="col-online">Online</th>
                        <th class="col-est">Estado</th>
                        <th class="col-ren">Renovação</th>
                        <th class="col-acts">Acções</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clientes as $i => $item)
                    @php
                        $estado = $item->plano_estado ?? null;
                        $ec = match($estado) {
                            'Ativo'    => 'eb-ativo',
                            'Em aviso' => 'eb-aviso',
                            'Suspenso' => 'eb-suspenso',
                            default    => 'eb-outro',
                        };
                    @endphp
                    <tr id="row-{{ $item->plano_id ?? 'c'.$item->cliente_id }}">
                        <td class="col-n" data-label="#">{{ $clientes->firstItem() + $i }}</td>
                        <td class="col-nm" data-label="Cliente">{{ $item->cliente_nome }}</td>
                        <td class="col-si" data-label="Site">{{ $item->site_nome ?? '—' }}</td>
                        <td class="col-pl" data-label="Plano">
                            @if($item->plano_nome)
                                {{ $item->plano_nome }}
                            @else
                                <span style="color:#bbb; font-style:italic;">Sem plano</span>
                            @endif
                        </td>
                        <td class="col-user" data-label="Username MikroTik">
                            @if($item->mikrotik_username)
                                <code title="Sync: {{ $item->mikrotik_synced_at ? \Carbon\Carbon::parse($item->mikrotik_synced_at)->format('d/m/Y H:i') : '—' }}">{{ $item->mikrotik_username }}</code>
                            @elseif($item->plano_id)
                                <span style="color:#e05a4f; font-size:0.8rem; font-weight:600;">Não sincronizado</span>
                            @else
                                <span style="color:#bbb; font-size:0.8rem;">—</span>
                            @endif
                        </td>
                        <td class="col-online" data-label="Online">
                            @if($item->plano_id && $item->mikrotik_username)
                                @php
                                    $onlineStatus = $item->mikrotik_online_status ?? null;
                                    $isOnline = $onlineStatus?->is_online ?? null;
                                @endphp
                                @if($isOnline === true)
                                    <span class="status-badge status-online">
                                        <span class="status-dot status-dot-on"></span>
                                        Online
                                    </span>
                                    <div class="downtime-info" title="Último acesso: {{ $onlineStatus->last_seen_online_at?->format('d/m/Y H:i') }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i> {{ $onlineStatus->last_seen_online_at?->diffForHumans() ?? '—' }}
                                    </div>
                                @elseif($isOnline === false)
                                    <span class="status-badge status-offline">
                                        <span class="status-dot status-dot-off"></span>
                                        Offline
                                    </span>
                                    <div class="downtime-info" title="Última queda: {{ $onlineStatus->last_seen_offline_at?->format('d/m/Y H:i') }}">
                                        <i class="bi bi-clock" aria-hidden="true"></i> {{ $onlineStatus->getDowntimeDays() >= 1
                                            ? number_format($onlineStatus->getDowntimeDays(), 1) . ' dias'
                                            : ($onlineStatus->getDowntimeHours() >= 1
                                                ? intval($onlineStatus->getDowntimeHours()) . 'h'
                                                : ($onlineStatus->getDowttimeMinutes() > 0 ? $onlineStatus->getDowttimeMinutes() . 'min' : 'agora')
                                            )
                                        }}
                                    </div>
                                @else
                                    <span class="status-badge status-unknown">
                                        <span class="status-dot status-dot-unknown"></span>
                                        Aguardando...
                                    </span>
                                @endif
                            @else
                                <span style="color:#bbb; font-size:0.8rem;">—</span>
                            @endif
                        </td>
                        <td class="col-est" data-label="Estado">
                            @if($estado)
                                <span class="ebadge {{ $ec }}">{{ $estado }}</span>
                            @else
                                <span style="color:#bbb;">—</span>
                            @endif
                        </td>
                        <td class="col-ren" data-label="Renovação">
                            {{ $item->proxima_renovacao ? \Carbon\Carbon::parse($item->proxima_renovacao)->format('d/m/Y') : '—' }}
                        </td>
                        <td class="col-acts" data-label="Acções">
                            @if($item->plano_id)
                            <div class="abtn-group" role="group" aria-label="Acções de {{ $item->cliente_nome }}">
                                <a href="{{ route('mikrotik.planos.detalhes', $item->plano_id) }}" class="btn-icon btn-ghost" title="Ver detalhes" aria-label="Ver detalhes"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                <button type="button" onclick="syncPlano({{ $item->plano_id }}, this)" class="btn-icon btn-warning" title="Sincronizar" aria-label="Sincronizar"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></button>
                                <button type="button" onclick="suspendPlano({{ $item->plano_id }}, this)" class="btn-icon btn-secondary" title="Suspender" aria-label="Suspender"><i class="bi bi-pause" aria-hidden="true"></i></button>
                                <button type="button" onclick="removePlano({{ $item->plano_id }}, this)" class="btn-icon btn-danger" title="Remover do MikroTik" aria-label="Remover do MikroTik"><i class="bi bi-trash" aria-hidden="true"></i></button>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr class="empty-row"><td colspan="9">Nenhum cliente MikroTik encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px;">{{ $clientes->links() }}</div>
    </div>

</div>

@push('scripts')
<script>
const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content || '';
const siteRoutes = @json($siteRoutes);
let currentSiteId = {{ $selectedSiteId ? (int)$selectedSiteId : 'null' }};

// Inicializar o href do botão Editar para o site actualmente seleccionado
if (currentSiteId && siteRoutes[currentSiteId]?.edit) {
    document.getElementById('detailEditLink').href = siteRoutes[currentSiteId].edit;
}

/* ── Pesquisa de clientes ── */
const clienteSearchInput = document.getElementById('clienteSearch');
let searchTimer;
clienteSearchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        navegarComPesquisa(this.value.trim());
    }, 500);
});
clienteSearchInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { clearTimeout(searchTimer); navegarComPesquisa(this.value.trim()); }
    if (e.key === 'Escape') { clearTimeout(searchTimer); navegarComPesquisa(''); }
});
clienteSearchInput.addEventListener('focus', function () {
    this.style.borderColor = '#f5a623';
    this.style.boxShadow   = '0 0 0 3px rgba(245,166,35,.15)';
});
clienteSearchInput.addEventListener('blur', function () {
    this.style.borderColor = '#dde3ec';
    this.style.boxShadow   = '';
});
function navegarComPesquisa(val) {
    const url = new URL(window.location.href);
    if (val) url.searchParams.set('search', val);
    else url.searchParams.delete('search');
    url.searchParams.delete('page');
    window.location.href = url.toString();
}
function limparPesquisa() { navegarComPesquisa(''); }
function aplicarFiltroEstado(val) {
    const url = new URL(window.location.href);
    if (val) url.searchParams.set('estado', val);
    else url.searchParams.delete('estado');
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

/* ── Dropdown pesquisável ── */
const picker   = document.getElementById('sitePicker');
const input    = document.getElementById('sitePickerInput');
const dropdown = document.getElementById('siteDropdown');
const search   = document.getElementById('siteSearch');
const list     = document.getElementById('siteList');
const items    = list.querySelectorAll('.site-picker__item');

input.addEventListener('click', () => { dropdown.classList.toggle('open'); if (dropdown.classList.contains('open')) search.focus(); });
document.addEventListener('click', e => { if (!picker.contains(e.target)) dropdown.classList.remove('open'); });

search.addEventListener('input', () => {
    const q = search.value.toLowerCase();
    let found = 0;
    items.forEach(item => {
        const match = item.dataset.name.toLowerCase().includes(q);
        item.style.display = match ? '' : 'none';
        if (match) found++;
    });
    let empty = list.querySelector('.site-picker__empty');
    if (!found) {
        if (!empty) { empty = document.createElement('div'); empty.className = 'site-picker__empty'; empty.textContent = 'Nenhum site encontrado.'; list.appendChild(empty); }
    } else if (empty) empty.remove();
});

items.forEach(item => {
    item.addEventListener('click', () => {
        const id   = item.dataset.id;
        const name = item.dataset.name;
        input.value = name === 'Todos os sites' ? '' : name;
        input.placeholder = name === 'Todos os sites' ? '— Todos os sites —' : name;
        items.forEach(i => i.classList.remove('active'));
        item.classList.add('active');
        dropdown.classList.remove('open');
        search.value = '';
        items.forEach(i => i.style.display = '');

        // Actualizar painel de detalhes
        updateDetailPanel(item);

        // Recarregar tabela com filtro
        const url = new URL(window.location.href);
        if (id) url.searchParams.set('site_id', id);
        else url.searchParams.delete('site_id');
        url.searchParams.delete('page');
        window.location.href = url.toString();
    });
});

function updateDetailPanel(item) {
    const id = item.dataset.id;
    const panel = document.getElementById('siteDetail');
    if (!id) { panel.classList.remove('visible'); return; }

    document.getElementById('detailName').textContent    = item.dataset.name;
    document.getElementById('detailLoc').textContent     = item.dataset.loc || '';
    document.getElementById('detailIp').textContent      = item.dataset.host + ':' + item.dataset.port;
    document.getElementById('detailClients').textContent = item.dataset.clients + ' cliente(s)';
    const statusEl = document.getElementById('detailStatus');
    statusEl.textContent = item.dataset.active === '1' ? 'Activo' : 'Inactivo';
    statusEl.className   = 'chip ' + (item.dataset.active === '1' ? 'chip-active' : 'chip-inactive');
    document.getElementById('detailTestResult').textContent = '';
    document.getElementById('detailEditLink').href = siteRoutes[id]?.edit || '#';
    panel.dataset.siteId = id;
    currentSiteId = id;
    panel.classList.add('visible');
}

/* ── Ver perfis do router ── */
function verPerfis(btn) {
    const panel = document.getElementById('siteDetail');
    const id    = panel.dataset.siteId;
    if (!id) return;
    const url = siteRoutes[id]?.profiles;
    if (!url) return;
    btn.disabled = true; btn.textContent = 'A carregar…';
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(d => {
            btn.disabled = false; btn.textContent = 'Ver perfis';
            if (d.ok && d.profiles) {
                alert('Perfis PPPoE no router:\n\n' + (d.profiles.length ? d.profiles.join('\n') : '(nenhum)'));
            } else {
                alert('Erro ao obter perfis.');
            }
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Ver perfis'; alert('Falha de ligação.'); });
}

/* ── Sync pendentes do site seleccionado ── */
function syncPendentesSite(btn) {
    const panel = document.getElementById('siteDetail');
    const id    = panel.dataset.siteId;
    if (!id) return;
    const url = siteRoutes[id]?.syncPendentes;
    if (!url) return;
    btn.disabled = true; btn.textContent = 'A sincronizar…';

    const controller = new AbortController();
    const tId = setTimeout(() => { controller.abort(); }, 20000); // 20s timeout

    fetch(url, { method: 'POST', signal: controller.signal, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken } })
        .then(r => r.json())
        .then(d => {
            clearTimeout(tId);
            const resultEl = document.getElementById('detailTestResult');
            resultEl.textContent = d.message || (d.ok ? 'Concluído.' : 'Erro.');
            resultEl.style.color = (d.failed > 0 || !d.ok) ? '#e05a4f' : '#2a8a55';
            btn.disabled = false; btn.textContent = 'Sync pendentes';
            if (d.errors && d.errors.length > 0) {
                alert('Falhas na sincronização:\n\n' + d.errors.join('\n'));
            }
            if (d.synced > 0) setTimeout(() => window.location.reload(), 1500);
        })
        .catch(err => {
            clearTimeout(tId);
            btn.disabled = false; btn.textContent = 'Sync pendentes';
            const msg = err.name === 'AbortError' ? 'Timeout — router demorou demasiado a responder' : String(err);
            alert('Erro: ' + msg);
        });
}

/* ── Testar ligação do site seleccionado ── */
function testSelectedSite() {
    const panel  = document.getElementById('siteDetail');
    const result = document.getElementById('detailTestResult');
    const id     = panel.dataset.siteId;
    if (!id) return;
    result.textContent = 'A testar…'; result.style.color = '#999';
    fetch(siteRoutes[id]?.test, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(d => {
            let msg = d.site_nome || '';
            if (d.identity && d.identity !== d.site_nome) msg += ' (MikroTik: ' + d.identity + ')';
            result.textContent = d.ok ? 'Ligado — ' + msg : (d.error || 'Erro');
            result.style.color = d.ok ? '#2a8a55' : '#e05a4f';
        })
        .catch(() => { result.textContent = 'Falha de rede'; result.style.color = '#e05a4f'; });
}

/* ── Sync geral ── */
function runSync(btn) {
    const el = document.getElementById('syncResult');
    btn.disabled = true; btn.textContent = 'A sincronizar…'; el.textContent = '';
    fetch('{{ route('mikrotik.run-sync') }}', {
        method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken }
    })
    .then(r => r.json())
    .then(d => {
        el.textContent = d.message || (d.ok ? 'Concluído.' : 'Erro.');
        el.style.color = d.ok ? '#2a8a55' : '#e05a4f';
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-arrow-repeat" aria-hidden="true"></i> Sync agora';
    })
    .catch(() => { el.textContent = 'Falha de rede.'; el.style.color = '#e05a4f'; btn.disabled = false; btn.innerHTML = '<i class="bi bi-arrow-repeat" aria-hidden="true"></i> Sync agora'; });
}

/* ── Acções na tabela ── */
function syncPlano(id, btn) {
    btn.disabled = true; btn.textContent = '…';
    fetch('{{ url('mikrotik/sync') }}/' + id, {
        method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken }
    })
    .then(r => r.json())
    .then(d => {
        if (d.ok) {
            btn.innerHTML = '<i class="bi bi-check-lg" aria-hidden="true"></i>';
            const row = document.getElementById('row-' + id);
            if (row) {
                if (d.mikrotik_username) {
                    const syncTitle = d.mikrotik_synced_at ? 'Sync: ' + d.mikrotik_synced_at : '';
                    const code = document.createElement('code');
                    code.title = syncTitle;
                    code.textContent = d.mikrotik_username;
                    row.cells[4].replaceChildren(code);
                }
            }
        } else {
            btn.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
            const msg = d.error || 'Falha desconhecida';
            alert('Erro ao sincronizar:\n' + msg);
        }
        setTimeout(() => { btn.disabled = false; btn.innerHTML = '<i class="bi bi-arrow-repeat" aria-hidden="true"></i>'; }, 2000);
    })
    .catch(err => {
        btn.disabled = false; btn.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
        alert('Erro de rede: ' + err);
    });
}

function suspendPlano(id, btn) {
    if (!confirm('Suspender este utilizador no MikroTik?')) return;
    btn.disabled = true;
    fetch('{{ url('mikrotik/suspend') }}/' + id, {
        method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken }
    })
    .then(r => r.json())
    .then(d => {
        if (d.ok) {
            const row = document.getElementById('row-' + id);
            if (row) row.cells[5].innerHTML = '<span class="ebadge eb-suspenso">Suspenso</span>';
        } else {
            alert('Erro ao suspender: ' + (d.error || 'Falha desconhecida'));
        }
        btn.innerHTML = d.ok ? '<i class="bi bi-check-lg" aria-hidden="true"></i>' : '<i class="bi bi-x-lg" aria-hidden="true"></i>';
        setTimeout(() => { btn.disabled = false; btn.innerHTML = '<i class="bi bi-pause" aria-hidden="true"></i>'; }, 2000);
    })
    .catch(err => { btn.disabled = false; btn.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>'; alert('Erro de rede: ' + err); });
}

function removePlano(id, btn) {
    if (!confirm('Remover permanentemente do MikroTik?')) return;
    btn.disabled = true;
    fetch('{{ url('mikrotik/remove') }}/' + id, {
        method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken }
    })
    .then(r => r.json())
    .then(d => {
        if (d.ok) {
            document.getElementById('row-' + id)?.remove();
        } else {
            btn.disabled = false; btn.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
            alert('Erro ao remover: ' + (d.error || 'Falha desconhecida'));
        }
    })
    .catch(err => { btn.disabled = false; btn.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>'; alert('Erro de rede: ' + err); });
}
</script>
@endpush
@endsection
