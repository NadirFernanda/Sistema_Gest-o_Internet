@extends('layouts.app')

@section('page-title', 'Diagnóstico PPPoE')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

@section('content')
<div class="diag-wrap">
    <div class="diag-header">
        <div>
            <h1>Diagnóstico PPPoE — Associação de Usernames</h1>
            <p>Clientes sem username configurado não podem ser suspensos/reactivados automaticamente.</p>
        </div>
        <a href="{{ route('mikrotik.index') }}" class="btn btn-ghost back-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar ao MikroTik</a>
    </div>

    @php $bulkUrl = route('mikrotik.diagnostico.bulk-fix') @endphp

    @foreach($dadosPorSite as $siteId => $dados)
    @php
        $site        = $dados['site'];
        $semUsername = $dados['semUsername'];
        $totalPlanos = $dados['totalPlanos'];
        $nSemUser    = $semUsername->count();
        $routerUrl   = route('mikrotik.sites.diagnostico-router', $site);
    @endphp

    <div class="site-block" data-site-id="{{ $site->id }}">

        {{-- Banner do site --}}
        <div class="site-banner">
            <div>
                <div class="site-banner__name">{{ $site->nome }}</div>
                <div class="site-banner__host">{{ $site->host }}</div>
            </div>
            <div class="site-banner__stats">
                <span class="stat-pill sp-total">{{ $totalPlanos }} planos</span>
                @if($nSemUser > 0)
                    <span class="stat-pill sp-warn"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> {{ $nSemUser }} sem username</span>
                @else
                    <span class="stat-pill sp-ok"><i class="bi bi-check-lg" aria-hidden="true"></i> Todos com username</span>
                @endif
                <button class="btn btn-primary btn-check-router"
                        onclick="verificarRouter({{ $site->id }}, '{{ $routerUrl }}')"
                        id="btn-router-{{ $site->id }}">
                    <i class="bi bi-plug" aria-hidden="true"></i> Verificar no router
                </button>
            </div>
        </div>

        {{-- Secção 1: sem username (BD only) --}}
        <div class="diag-section">
            <div class="diag-section-head">
                <h4>Sem username configurado</h4>
                <span class="count-badge {{ $nSemUser > 0 ? 'red' : 'green' }}">{{ $nSemUser }}</span>
                <span style="font-size:0.78rem;color:#aaa;margin-left:4px;">detectado na base de dados</span>
                @if($nSemUser > 0)
                <label style="margin-left:auto;display:inline-flex;align-items:center;gap:6px;font-size:0.8rem;color:#666;cursor:pointer;user-select:none;">
                    <input type="checkbox" class="fix-cb" id="chk-all-sem-{{ $site->id }}"
                           onchange="toggleAllSem({{ $site->id }}, this.checked)">
                    Seleccionar todos
                </label>
                @endif
            </div>
            @if($semUsername->isNotEmpty())
            <table class="diag-table" id="tbl-sem-{{ $site->id }}">
                <thead>
                    <tr>
                        <th style="width:28px;"></th>
                        <th>Cliente</th>
                        <th>Telefone</th>
                        <th>Estado</th>
                        <th>Renova&ccedil;&atilde;o</th>
                        <th>Novo username</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($semUsername as $plano)
                    @php $tel = preg_replace('/\D/', '', $plano->cliente?->contato ?? '') @endphp
                    <tr id="sem-row-{{ $plano->id }}">
                        <td>
                            <input type="checkbox" class="fix-cb sem-cb-{{ $site->id }}"
                                   data-plano-id="{{ $plano->id }}"
                                   onchange="updateBulkBarSem({{ $site->id }})">
                        </td>
                        <td style="font-weight:600;color:#222;">{{ $plano->cliente?->nome ?? '—' }}</td>
                        <td><code class="uname">{{ $tel ?: '—' }}</code></td>
                        <td>
                            @php $est = $plano->estado @endphp
                            <span class="ebadge {{ $est === 'Ativo' ? 'eb-ativo' : ($est === 'Suspenso' ? 'eb-suspenso' : 'eb-aviso') }}">
                                {{ $est }}
                            </span>
                        </td>
                        <td style="font-size:0.82rem;color:#777;">
                            {{ $plano->proxima_renovacao ? \Carbon\Carbon::parse($plano->proxima_renovacao)->format('d/m/Y') : '—' }}
                        </td>
                        <td>
                            <input type="text" class="fix-input sem-input-{{ $site->id }}"
                                   id="sem-input-{{ $plano->id }}"
                                   data-plano-id="{{ $plano->id }}"
                                   placeholder="{{ $tel ?: 'ex: 9XXXXXXXX' }}"
                                   value="{{ $tel }}"
                                   oninput="updateBulkBarSem({{ $site->id }})">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            {{-- Barra de acção bulk para "sem username" --}}
            <div class="bulk-bar" id="bulk-bar-sem-{{ $site->id }}">
                <div class="bulk-bar-left">
                    <span class="bulk-count" id="bulk-count-sem-{{ $site->id }}">0 seleccionados</span>
                        <button class="btn btn-primary btn-bulk-fix" id="btn-bulk-sem-{{ $site->id }}"
                            onclick="corrigirSeleccionados('sem', {{ $site->id }}, '{{ $bulkUrl }}')">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Corrigir seleccionados
                    </button>
                </div>
                <span class="bulk-result" id="bulk-result-sem-{{ $site->id }}"></span>
            </div>
            @else
            <div class="empty-note"><i class="bi bi-check-lg" aria-hidden="true"></i> Nenhum plano sem username neste site.</div>
            @endif
        </div>

        {{-- Secção 2: resultado da verificação no router (carregado via AJAX) --}}
        <div class="diag-section router-check-area" id="router-area-{{ $site->id }}" style="display:none;">
            <div class="router-loading" id="router-loading-{{ $site->id }}">
                A consultar o router&hellip; (pode demorar alguns segundos)
            </div>
            <div class="router-error" id="router-error-{{ $site->id }}"></div>

            {{-- Planos com username inválido --}}
            <div id="router-invalid-{{ $site->id }}" style="display:none;">
                <div class="diag-section-head" style="border-top:1px solid #f2f4f7;">
                    <h4>Username configurado mas n&atilde;o existe no router</h4>
                    <span class="count-badge red" id="router-invalid-count-{{ $site->id }}">0</span>
                    <span style="font-size:0.78rem;color:#aaa;margin-left:4px;">seleccione o secret correcto e clique Corrigir</span>
                    <label style="margin-left:auto;display:inline-flex;align-items:center;gap:6px;font-size:0.8rem;color:#666;cursor:pointer;user-select:none;">
                        <input type="checkbox" class="fix-cb" id="chk-all-inv-{{ $site->id }}"
                               onchange="toggleAllInv({{ $site->id }}, this.checked)">
                        Seleccionar todos
                    </label>
                </div>
                <table class="diag-table">
                    <thead>
                        <tr>
                            <th style="width:28px;"></th>
                            <th>Cliente</th>
                            <th>Telefone</th>
                            <th>Username actual (errado)</th>
                            <th>Novo username (secret do router)</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody id="router-invalid-body-{{ $site->id }}"></tbody>
                </table>
                {{-- Barra de acção bulk para "username errado" --}}
                <div class="bulk-bar" id="bulk-bar-inv-{{ $site->id }}">
                    <div class="bulk-bar-left">
                        <span class="bulk-count" id="bulk-count-inv-{{ $site->id }}">0 seleccionados</span>
                        <button class="btn btn-primary btn-bulk-fix" id="btn-bulk-inv-{{ $site->id }}"
                                onclick="corrigirSeleccionados('inv', {{ $site->id }}, '{{ $bulkUrl }}')">
                            <i class="bi bi-check-lg" aria-hidden="true"></i> Corrigir seleccionados
                        </button>
                    </div>
                    <span class="bulk-result" id="bulk-result-inv-{{ $site->id }}"></span>
                </div>
            </div>

            {{-- Secrets órfãos --}}
            <div id="router-orphan-{{ $site->id }}" style="display:none;">
                <div class="diag-section-head" style="border-top:1px solid #f2f4f7;">
                    <h4>Secrets no router sem plano associado</h4>
                    <span class="count-badge" id="router-orphan-count-{{ $site->id }}">0</span>
                    <span style="font-size:0.78rem;color:#aaa;margin-left:4px;">podem ser usados como username para os planos acima</span>
                </div>
                <table class="diag-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Perfil</th>
                            <th>Desactivado</th>
                            <th>Coment&aacute;rio</th>
                        </tr>
                    </thead>
                    <tbody id="router-orphan-body-{{ $site->id }}"></tbody>
                </table>
            </div>

            {{-- Resumo OK --}}
            <div id="router-ok-{{ $site->id }}" style="display:none;" class="empty-note"></div>
        </div>

    </div>{{-- .site-block --}}
    @endforeach

    {{-- ── Quedas Simultâneas (problema no router do ISP) ── --}}
    @if(!empty($simultaneos) || !empty($scheduledDropsGlobal))
    <div style="margin-top:32px;">
        <h2 style="font-size:1.1rem;font-weight:800;color:#1a1a2e;margin-bottom:16px;">
            Análise de Padrões de Queda — Últimos 30 dias
        </h2>

        @if(!empty($simultaneos))
        <div style="background:#fdecea;border:1.5px solid #e05a4f;border-radius:12px;padding:16px 20px;margin-bottom:16px;">
            <div style="font-weight:800;font-size:.97rem;color:#922b21;margin-bottom:10px;">
                <i class="bi bi-circle-fill" aria-hidden="true"></i> Quedas simultâneas detectadas — causa no router do ISP
            </div>
            <p style="font-size:.88rem;color:#7a1c1c;margin:0 0 12px;">
                Múltiplos clientes a cair ao mesmo tempo indica problema no próprio router (Scheduler, reinício de serviço PPP, corte de energia).
                Verificar <strong>System → Scheduler</strong> e <strong>Log</strong> nestes horários.
            </p>
            <table style="width:100%;border-collapse:collapse;font-size:.86rem;background:#fff;border-radius:8px;overflow:hidden;">
                <thead>
                    <tr style="background:#fdecea;">
                        <th style="padding:8px 12px;text-align:left;border-bottom:1px solid #f5bab5;">Horário</th>
                        <th style="padding:8px 12px;text-align:center;border-bottom:1px solid #f5bab5;">Ocorrências</th>
                        <th style="padding:8px 12px;text-align:center;border-bottom:1px solid #f5bab5;">Máx. clientes</th>
                        <th style="padding:8px 12px;text-align:center;border-bottom:1px solid #f5bab5;">Média</th>
                        <th style="padding:8px 12px;text-align:left;border-bottom:1px solid #f5bab5;">Clientes afectados (ex.)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($simultaneos as $s)
                    <tr style="border-bottom:1px solid #fdecea;">
                        <td style="padding:8px 12px;font-weight:700;font-size:.95rem;">{{ $s['horario'] }}h</td>
                        <td style="padding:8px 12px;text-align:center;font-weight:700;color:#c0392b;">{{ $s['ocorrencias'] }}×</td>
                        <td style="padding:8px 12px;text-align:center;">{{ $s['max_clientes'] }}</td>
                        <td style="padding:8px 12px;text-align:center;">{{ $s['avg_clientes'] }}</td>
                        <td style="padding:8px 12px;color:#555;">
                            {{ implode(', ', $s['planos_exemplo']) }}
                            @if($s['total_planos'] > 5)
                                <span style="color:#aaa;">+{{ $s['total_planos'] - 5 }} mais</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        {{-- Motivos de desconexão do cluster --}}
        @if(!empty($motivosCluster))
        <div style="background:#f0f4f9;border:1px solid #d0d8e8;border-radius:12px;padding:16px 20px;margin-bottom:16px;">
            <div style="font-weight:800;font-size:.97rem;color:#1a1a2e;margin-bottom:10px;">
                <i class="bi bi-search" aria-hidden="true"></i> Motivos de desconexão — clientes do cluster (últimos 30 dias)
            </div>
            <p style="font-size:.85rem;color:#666;margin:0 0 12px;">
                <strong>lcp-echo-timeout</strong> = sinal fraco, cabo ou equipamento intermédio a perder sinal.<br>
                <strong>Falha de ligação física</strong> = link down — cabo desligado, antena desalinhada, ONU sem sinal.<br>
                <strong>Desconectado pelo administrador</strong> = alguém no WinBox desconectou manualmente (ou Scheduler).
            </p>
            <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">
                @foreach($motivosCluster as $m)
                @php
                    $cor = match(true) {
                        str_contains($m['motivo'], 'lcp') || str_contains($m['motivo'], 'físic') => '#c0392b',
                        str_contains($m['motivo'], 'autenticaç') => '#e67e22',
                        str_contains($m['motivo'], 'administrador') || str_contains($m['motivo'], 'Desconectado pelo') => '#8e44ad',
                        str_contains($m['motivo'], 'utilizador') => '#27ae60',
                        default => '#555',
                    };
                    $bg = match(true) {
                        str_contains($m['motivo'], 'lcp') || str_contains($m['motivo'], 'físic') => '#fdecea',
                        str_contains($m['motivo'], 'autenticaç') => '#fef9ec',
                        str_contains($m['motivo'], 'administrador') || str_contains($m['motivo'], 'Desconectado pelo') => '#f5f0fb',
                        str_contains($m['motivo'], 'utilizador') => '#eafaf1',
                        default => '#f0f4f9',
                    };
                @endphp
                <div style="background:{{ $bg }};border:1px solid {{ $cor }}33;border-radius:10px;padding:10px 16px;min-width:160px;">
                    <div style="font-size:1.3rem;font-weight:800;color:{{ $cor }};">{{ $m['contagem'] }}
                        <span style="font-size:.85rem;font-weight:400;color:#aaa;">{{ $m['percentagem'] }}%</span>
                    </div>
                    <div style="font-size:.8rem;color:#555;margin-top:2px;">{{ $m['motivo'] }}</div>
                </div>
                @endforeach
            </div>
        </div>
        @elseif(!empty($clusterPlanoIds))
        <div style="background:#f7f8fa;border:1px solid #e0e4ea;border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:.87rem;color:#888;">
            Nenhum motivo de desconexão registado para os clientes do cluster.
            Corre <code>php artisan mikrotik:backfill-disconnect-reasons</code> para tentar preencher a partir dos logs do router.
        </div>
        @endif

        @if(!empty($scheduledDropsGlobal))
        @php
            // Separar os que provavelmente são simultâneos dos individuais
            $horariosSimultaneos = collect($simultaneos)->pluck('horario')->flip()->all();
            $dropsIndividuais = array_filter($scheduledDropsGlobal, fn($d) => !isset($horariosSimultaneos[$d['horario']]));
            $dropsISP         = array_filter($scheduledDropsGlobal, fn($d) =>  isset($horariosSimultaneos[$d['horario']]));
        @endphp
        @if(!empty($dropsIndividuais))
        <div style="background:#fff8ec;border:1.5px solid #f5a623;border-radius:12px;padding:16px 20px;">
            <div style="font-weight:800;font-size:.97rem;color:#b36b00;margin-bottom:10px;">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Quedas individuais em horário fixo — possível Scheduler no router do cliente
            </div>
            <p style="font-size:.88rem;color:#7a5200;margin:0 0 12px;">
                Estes clientes têm quedas recorrentes no mesmo horário mas NÃO em simultâneo com outros.
                Pode ser uma regra no router do próprio cliente ou instabilidade recorrente.
            </p>
            <table style="width:100%;border-collapse:collapse;font-size:.86rem;background:#fff;border-radius:8px;overflow:hidden;">
                <thead>
                    <tr style="background:#fff8ec;">
                        <th style="padding:8px 12px;text-align:left;border-bottom:1px solid #ffe6a0;">Cliente</th>
                        <th style="padding:8px 12px;text-align:left;border-bottom:1px solid #ffe6a0;">Username</th>
                        <th style="padding:8px 12px;text-align:center;border-bottom:1px solid #ffe6a0;">Horário</th>
                        <th style="padding:8px 12px;text-align:center;border-bottom:1px solid #ffe6a0;">Dias</th>
                        <th style="padding:8px 12px;text-align:center;border-bottom:1px solid #ffe6a0;">%</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dropsIndividuais as $d)
                    <tr style="border-bottom:1px solid #fff8ec;">
                        <td style="padding:7px 12px;">{{ $d['cliente'] }}</td>
                        <td style="padding:7px 12px;font-family:monospace;font-size:.83rem;">{{ $d['username'] }}</td>
                        <td style="padding:7px 12px;text-align:center;font-weight:700;">{{ $d['horario'] }}h</td>
                        <td style="padding:7px 12px;text-align:center;">{{ $d['dias'] }}×</td>
                        <td style="padding:7px 12px;text-align:center;">{{ $d['percentagem'] }}%</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
        @endif
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
const _csrf = document.querySelector('meta[name=csrf-token]').content;

// ──────────────────────────────────────────────
// Verificar router (AJAX)
// ──────────────────────────────────────────────
function verificarRouter(siteId, url) {
    const btn      = document.getElementById('btn-router-' + siteId);
    const area     = document.getElementById('router-area-' + siteId);
    const loading  = document.getElementById('router-loading-' + siteId);
    const errBox   = document.getElementById('router-error-' + siteId);

    btn.disabled        = true;
    btn.textContent     = 'A verificar…';
    area.style.display  = '';
    loading.style.display = '';
    errBox.style.display  = 'none';

    // Ocultar secções de resultado anteriores
    ['router-invalid-', 'router-orphan-', 'router-ok-'].forEach(p => {
        const el = document.getElementById(p + siteId);
        if (el) el.style.display = 'none';
    });

    fetch(url, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': _csrf } })
        .then(r => r.json().then(data => ({ ok: r.ok, data })))
        .then(({ ok, data }) => {
            loading.style.display = 'none';

            if (!ok) {
                errBox.textContent   = data.error || 'Erro ao contactar o router.';
                errBox.style.display = '';
                btn.disabled         = false;
                btn.innerHTML        = '<i class="bi bi-plug" aria-hidden="true"></i> Tentar novamente';
                return;
            }

            const orphanList  = data.secretsOrfaos || [];
            const invalidList = data.planosUsernameErrado || [];

            // ── Planos com username inválido ──
            const invalidWrap  = document.getElementById('router-invalid-' + siteId);
            const invalidBody  = document.getElementById('router-invalid-body-' + siteId);
            const invalidCount = document.getElementById('router-invalid-count-' + siteId);

            if (invalidList.length > 0) {
                invalidCount.textContent = invalidList.length;

                // Auto-match: se o comentário do secret contiver parte do nome do cliente
                function autoMatch(clienteNome) {
                    const nome = clienteNome.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'');
                    const parts = nome.split(/\s+/).filter(w => w.length > 3);
                    for (const s of orphanList) {
                        const cmt = (s.comment || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'');
                        if (parts.some(w => cmt.includes(w))) return s.name;
                    }
                    return '';
                }

                // Opções de secret órfão (com comentário do router)
                const orphanOptionsHtml = orphanList.map(s => {
                    const label = s.comment
                        ? `${esc(s.name)} — ${esc(s.comment)}${s.disabled==='yes' ? ' (desactivado)' : ''}`
                        : `${esc(s.name)}${s.disabled==='yes' ? ' (desactivado)' : ''}`;
                    return `<option value="${esc(s.name)}">${label}</option>`;
                }).join('');

                // Gerar linhas — opção "criar no router" é específica por plano (usa o username actual)
                invalidBody.innerHTML = invalidList.map(p => {
                    const createOpt = `<option value="${esc(p.mikrotik_username)}" data-create="1">` +
                        `${esc(p.mikrotik_username)} — criar no router com este username</option>`;
                    const selectHtml = `<select class="fix-select inv-select-${siteId}" id="inv-sel-${p.plano_id}"
                                    data-plano-id="${p.plano_id}" data-current="${esc(p.mikrotik_username)}"
                                    onchange="updateBulkBarInv(${siteId})">
                                <option value="">— escolher secret —</option>
                                ${createOpt}
                                ${orphanOptionsHtml}
                            </select>`;
                    return `
                    <tr id="inv-row-${p.plano_id}">
                        <td><input type="checkbox" class="fix-cb inv-cb-${siteId}"
                                   data-plano-id="${p.plano_id}"
                                   onchange="updateBulkBarInv(${siteId})"></td>
                        <td style="font-weight:600;color:#222;">${esc(p.cliente_nome)}</td>
                        <td><code class="uname">${esc(p.cliente_tel || '—')}</code></td>
                        <td><code class="uname missing">${esc(p.mikrotik_username)}</code></td>
                        <td>${selectHtml}</td>
                        <td><span class="ebadge ${ p.estado==='Ativo' ? 'eb-ativo' : (p.estado==='Suspenso' ? 'eb-suspenso' : 'eb-aviso') }">${esc(p.estado)}</span></td>
                    </tr>`;
                }).join('');

                // Pré-seleccionar: orphan match → verde | sem match → "criar no router" → azul
                invalidList.forEach(p => {
                    const sel = document.getElementById('inv-sel-' + p.plano_id);
                    if (!sel) return;
                    const matched = autoMatch(p.cliente_nome || '');
                    if (matched) {
                        sel.value = matched;
                        sel.style.borderColor = '#27ae60';
                        sel.title = 'Auto-match pelo nome do cliente';
                    } else {
                        // Pré-seleccionar "criar no router" — o username actual já é correcto
                        sel.value = p.mikrotik_username;
                        sel.style.borderColor = '#4a90d9';
                        sel.title = 'Secret não existe — será criado no router com este username';
                    }
                });
                updateBulkBarInv(siteId);

                invalidWrap.style.display = '';
            }

            // ── Secrets órfãos ──
            const orphanWrap  = document.getElementById('router-orphan-' + siteId);
            const orphanBody  = document.getElementById('router-orphan-body-' + siteId);
            const orphanCount = document.getElementById('router-orphan-count-' + siteId);

            if (orphanList.length > 0) {
                orphanCount.textContent = orphanList.length;
                orphanBody.innerHTML = orphanList.map(s => `
                    <tr>
                        <td><code class="uname orphan">${esc(s.name)}</code></td>
                        <td style="color:#666;">${esc(s.profile || '—')}</td>
                        <td style="color:${ s.disabled==='yes' ? '#c0392b' : '#2a8a55' };font-weight:700;">
                            ${ s.disabled==='yes' ? 'Sim' : 'Não' }
                        </td>
                        <td style="color:#888;font-size:0.8rem;">${esc(s.comment || '—')}</td>
                    </tr>`).join('');
                orphanWrap.style.display = '';
            }

            // Injectar secrets órfãos como sugestões nos inputs "sem username" deste site
            if (orphanList.length > 0) {
                const datalistId = 'orphan-dl-' + siteId;
                let dl = document.getElementById(datalistId);
                if (!dl) {
                    dl = document.createElement('datalist');
                    dl.id = datalistId;
                    document.body.appendChild(dl);
                }
                dl.innerHTML = orphanList.map(s => `<option value="${esc(s.name)}">`).join('');
                // Ligar datalist a todos os inputs "sem username" deste site
                document.querySelectorAll('.sem-input-' + siteId).forEach(inp => {
                    inp.setAttribute('list', datalistId);
                    inp.placeholder = 'escolher ou digitar…';
                });
            }

            // ── Resumo OK ──
            const okDiv    = document.getElementById('router-ok-' + siteId);
            const planosOk = data.planosOk || 0;
            if (invalidList.length === 0 && orphanList.length === 0) {
                okDiv.innerHTML = `<i class="bi bi-check-lg" aria-hidden="true"></i> Tudo correcto — ${planosOk} plano(s) com username válido no router.`;
                okDiv.style.display = '';
            } else {
                okDiv.innerHTML = `<i class="bi bi-check-lg" aria-hidden="true"></i> ${planosOk} plano(s) correctamente associados | ${data.totalSecrets} secrets no router.`;
                okDiv.style.display = '';
            }

            btn.disabled    = false;
            btn.innerHTML = '<i class="bi bi-plug" aria-hidden="true"></i> Verificar novamente';
        })
        .catch(err => {
            loading.style.display  = 'none';
            errBox.textContent     = 'Erro de rede: ' + err.message;
            errBox.style.display   = '';
            btn.disabled           = false;
            btn.innerHTML          = '<i class="bi bi-plug" aria-hidden="true"></i> Tentar novamente';
        });
}

// ──────────────────────────────────────────────
// Select All helpers
// ──────────────────────────────────────────────
function toggleAllSem(siteId, checked) {
    document.querySelectorAll('.sem-cb-' + siteId).forEach(cb => { cb.checked = checked; });
    updateBulkBarSem(siteId);
}

function toggleAllInv(siteId, checked) {
    document.querySelectorAll('.inv-cb-' + siteId).forEach(cb => { cb.checked = checked; });
    updateBulkBarInv(siteId);
}

// ──────────────────────────────────────────────
// Bulk bar update (sem username)
// ──────────────────────────────────────────────
function updateBulkBarSem(siteId) {
    const checked    = [...document.querySelectorAll('.sem-cb-' + siteId)].filter(c => c.checked);
    const withValue  = checked.filter(cb => {
        const inp = document.getElementById('sem-input-' + cb.dataset.planoId);
        return inp && inp.value.trim() !== '';
    });
    const bar     = document.getElementById('bulk-bar-sem-' + siteId);
    const countEl = document.getElementById('bulk-count-sem-' + siteId);
    const btn     = document.getElementById('btn-bulk-sem-' + siteId);

    countEl.textContent = checked.length + ' seleccionado' + (checked.length !== 1 ? 's' : '')
        + (checked.length > withValue.length && withValue.length > 0
            ? ' (' + withValue.length + ' com username preenchido)'
            : '');
    btn.disabled = withValue.length === 0;

    if (checked.length > 0) {
        bar.classList.add('visible');
    } else {
        bar.classList.remove('visible');
        document.getElementById('bulk-result-sem-' + siteId).style.display = 'none';
    }
}

// ──────────────────────────────────────────────
// Bulk bar update (username errado)
// ──────────────────────────────────────────────
function updateBulkBarInv(siteId) {
    const checked    = [...document.querySelectorAll('.inv-cb-' + siteId)].filter(c => c.checked);
    const withValue  = checked.filter(cb => {
        const sel = document.getElementById('inv-sel-' + cb.dataset.planoId);
        return sel && sel.value.trim() !== '';
    });
    const bar     = document.getElementById('bulk-bar-inv-' + siteId);
    const countEl = document.getElementById('bulk-count-inv-' + siteId);
    const btn     = document.getElementById('btn-bulk-inv-' + siteId);

    if (checked.length === 0) {
        countEl.textContent = '0 seleccionados';
        btn.disabled = true;
        bar.classList.remove('visible');
        document.getElementById('bulk-result-inv-' + siteId).style.display = 'none';
        return;
    }

    bar.classList.add('visible');

    if (withValue.length === 0) {
        countEl.textContent = checked.length + ' seleccionado' + (checked.length !== 1 ? 's' : '')
            + ' — escolhe o secret no dropdown de cada linha';
        btn.disabled = true;
    } else {
        countEl.textContent = checked.length + ' seleccionado' + (checked.length !== 1 ? 's' : '')
            + (withValue.length < checked.length ? ' (' + withValue.length + ' prontos para corrigir)' : '');
        btn.disabled = false;
    }
}

// ──────────────────────────────────────────────
// Corrigir seleccionados (bulk POST)
// ──────────────────────────────────────────────
function corrigirSeleccionados(tipo, siteId, url) {
    const cbClass  = tipo === 'sem' ? '.sem-cb-' + siteId : '.inv-cb-' + siteId;
    const inputFn  = tipo === 'sem'
        ? id => { const el = document.getElementById('sem-input-' + id); return el ? el.value.trim() : ''; }
        : id => { const el = document.getElementById('inv-sel-' + id);   return el ? el.value.trim() : ''; };

    const btn      = document.getElementById('btn-bulk-' + tipo + '-' + siteId);
    const resultEl = document.getElementById('bulk-result-' + tipo + '-' + siteId);

    const checked = [...document.querySelectorAll(cbClass)].filter(c => c.checked);
    if (checked.length === 0) return;

    const fixes = checked.map(cb => ({
        plano_id: parseInt(cb.dataset.planoId),
        username: inputFn(cb.dataset.planoId),
    })).filter(f => f.username !== '');

    if (fixes.length === 0) {
        resultEl.textContent  = 'Preenche o username para os planos seleccionados.';
        resultEl.className    = 'bulk-result err';
        resultEl.style.display = '';
        return;
    }

    btn.disabled    = true;
    btn.textContent = 'A guardar…';
    resultEl.style.display = 'none';

    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept':        'application/json',
            'X-CSRF-TOKEN':  _csrf,
        },
        body: JSON.stringify({ fixes }),
    })
    .then(r => r.json().then(data => ({ ok: r.ok, data })))
    .then(({ ok, data }) => {
        if (ok && data.updated > 0) {
            // Remover linhas corrigidas da tabela
            fixes.forEach(f => {
                const row = document.getElementById(
                    tipo === 'sem' ? 'sem-row-' + f.plano_id : 'inv-row-' + f.plano_id
                );
                if (row) row.remove();
            });

            const plural = data.updated !== 1 ? 's' : '';
            const msg = `${data.updated} plano${plural} corrigido${plural}`;
            const warn = data.errors && data.errors.length
                ? ' (' + data.errors.join('; ') + ')'
                : '';

            resultEl.textContent   = msg + warn;
            resultEl.className     = 'bulk-result ok';
            resultEl.style.display = '';

            // Atualizar contador no badge
            const remaining = document.querySelectorAll(cbClass).length;
            if (remaining === 0) {
                document.getElementById('bulk-bar-' + tipo + '-' + siteId).classList.remove('visible');
            }
        } else {
            resultEl.textContent  = data.message || data.error || 'Erro desconhecido';
            resultEl.className    = 'bulk-result err';
            resultEl.style.display = '';
        }

        btn.disabled    = false;
        btn.innerHTML = '<i class="bi bi-check-lg" aria-hidden="true"></i> Corrigir seleccionados';
    })
    .catch(err => {
        resultEl.textContent   = 'Erro de rede: ' + err.message;
        resultEl.className     = 'bulk-result err';
        resultEl.style.display = '';
        btn.disabled           = false;
        btn.innerHTML          = '<i class="bi bi-check-lg" aria-hidden="true"></i> Corrigir seleccionados';
    });
}

function esc(str) {
    if (str == null) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
@endpush
