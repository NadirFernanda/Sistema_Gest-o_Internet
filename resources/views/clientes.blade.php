@extends('layouts.app')

@section('page-title', isset($cliente) ? 'Ficha do Cliente' : 'Clientes')

@section('content')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush
@if(session('success'))
    <div class="alert alert-success" style="margin-bottom:18px; border-radius:8px; background:#eafaf1; color:#218c5b; padding:12px 18px; font-size:1.08rem;">
        <strong>Sucesso:</strong> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger" style="margin-bottom:18px; border-radius:8px; background:#faeaea; color:#c0392b; padding:12px 18px; font-size:1.08rem;">
        <strong>Erro:</strong> {{ session('error') }}
    </div>
@endif
    <div class="clientes-container {{ isset($clientes) ? 'clients-page-container' : '' }}">

        @if(isset($clientes))
            <section class="clients-page" aria-labelledby="clients-page-title">
                <header class="clients-page__header">
                    <div>
                        <span class="clients-page__eyebrow">GESTÃO DE CLIENTES</span>
                        <h1 id="clients-page-title">Clientes</h1>
                        <p>Consulte os clientes do site em gestão e aceda às suas fichas.</p>
                    </div>
                    @can('clientes.create')
                        @if(!auth()->user()->hasRole('colaborador'))
                            <a href="{{ route('clientes.create') }}" class="clients-page__primary">+ Cadastrar cliente</a>
                        @endif
                    @endcan
                </header>

                <div class="clients-page__panel">
                    <div class="clients-page__toolbar">
                        <form method="GET" action="{{ route('clientes') }}" id="formBuscaCliente" class="clients-page__search" role="search">
                            <label for="buscaClientes" class="clients-page__label">Pesquisar cliente</label>
                            <div class="clients-page__search-controls">
                                <input type="search" name="busca" id="buscaClientes" placeholder="Nome, BI, email ou contacto" value="{{ request('busca') }}">
                                <button type="submit">Pesquisar</button>
                            </div>
                        </form>
                        <div class="clients-page__exports" aria-label="Exportar clientes">
                            <a href="{{ route('clientes.export.excel', request()->only('busca')) }}" title="Exportar lista em Excel">Excel</a>
                            <a href="{{ route('clientes.export.pdf', request()->only('busca')) }}" title="Exportar lista em PDF" target="_blank" rel="noopener">PDF</a>
                        </div>
                    </div>

                    <div class="clients-page__summary">
                        <span>{{ $clientes->total() }} {{ $clientes->total() === 1 ? 'cliente encontrado' : 'clientes encontrados' }}</span>
                        @if(request()->filled('busca'))
                            <a href="{{ route('clientes') }}">Limpar pesquisa</a>
                        @endif
                    </div>

                    <div class="clients-page__list" id="clientesLista">
                        @forelse($clientes as $c)
                            <article class="clients-page__row">
                                <div class="clients-page__identity">
                                    <span class="clients-page__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->nome, 0, 1)) }}</span>
                                    <div>
                                        <a class="clients-page__name" href="{{ route('clientes.show', $c->id) }}">{{ $c->nome }}</a>
                                        <span class="clients-page__meta">BI/NIF: {{ $c->bi ?? '—' }}</span>
                                    </div>
                                </div>
                                <div class="clients-page__contact">
                                    <span>Contacto</span>
                                    <strong>{{ $c->contato ?: '—' }}</strong>
                                </div>
                                <div class="clients-page__actions">
                                    <a href="{{ route('clientes.show', $c->id) }}">Ver ficha</a>
                                    <a href="{{ route('clientes.ficha.pdf', $c->id) }}" target="_blank" rel="noopener">PDF</a>
                                    @can('clientes.edit')
                                        <a href="{{ route('clientes.edit', $c->id) }}">Editar</a>
                                    @endcan
                                    @can('clientes.delete')
                                        <form action="{{ route('clientes.destroy', $c->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="clients-page__delete" onclick="return confirm('Excluir cliente?')">Excluir</button>
                                        </form>
                                    @endcan
                                </div>
                            </article>
                        @empty
                            <div class="clients-page__empty">
                                <strong>Nenhum cliente encontrado.</strong>
                                <span>{{ request()->filled('busca') ? 'Tente pesquisar por outro nome, BI, email ou contacto.' : 'Cadastre o primeiro cliente deste site.' }}</span>
                            </div>
                        @endforelse
                    </div>

                    @if($clientes->hasPages())
                        <div class="clients-page__pagination">{{ $clientes->links() }}</div>
                    @endif
                </div>
            </section>
        @endif

        @if(isset($cliente))
        <header class="sg-panel-header">
            <div class="sg-panel-header__copy">
                <span class="sg-panel-header__eyebrow">AngolaWiFi · Clientes</span>
                <h1>{{ $cliente->nome }}</h1>
                <p>Ficha do cliente e serviços associados</p>
            </div>
            <div class="sg-panel-header__actions">
                <a href="{{ route('clientes') }}" class="btn btn-ghost">← Clientes</a>
            </div>
        </header>
        {{-- Barra de ações e busca (padronizada com Planos: pesquisa à esquerda, CTAs à direita) --}}
        <div class="clientes-toolbar" style="max-width:1100px;margin:18px auto;display:flex;flex-wrap:nowrap;gap:8px;align-items:center;">
            <form method="GET" action="{{ url('/clientes') }}" id="formBuscaCliente" style="display:contents;">
                <input type="search" name="busca" id="buscaClientes" placeholder="Pesquise por nome etc..." value="{{ request('busca') }}"
                       onsearch="this.form.submit()"
                       style="flex:1;min-width:160px;max-width:260px;height:40px;padding:8px 14px;border-radius:8px;border:2px solid var(--yellow-500);background:#fff;font-size:0.95rem;color:#1a1a1a;outline:none;" />
                <button type="submit" class="client-toolbar__action">Pesquisar</button>
            </form>
            @can('clientes.create')
                @php $user = auth()->user(); @endphp
                @if(!$user || !$user->hasRole('colaborador'))
                    <a href="{{ url('/clientes/create') }}" class="btn btn-cta" style="white-space:nowrap;">Cadastrar</a>
                @endif
            @endcan
            <a href="{{ route('clientes.export.excel', request()->only('busca')) }}" class="btn client-toolbar__action" title="Exportar lista em Excel">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                Excel
            </a>
            <a href="{{ route('clientes.export.pdf', request()->only('busca')) }}" class="btn client-toolbar__action" title="Exportar lista em PDF" target="_blank" rel="noopener">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                PDF
            </a>
            @if(isset($cliente))
                @role('Administrador')
                <a href="{{ route('planos.create', ['cliente_id' => $cliente->id]) }}" class="btn btn-cta" style="white-space:nowrap;">+ Novo Plano</a>
                @endrole
            @endif
            <a href="{{ route('dashboard') }}" class="btn btn-ghost" style="white-space:nowrap;">Painel</a>
        </div>
        @endif

        {{-- Se estiver na ficha de um cliente específico --}}
        @if(isset($cliente))

            {{-- Modernized ficha (card + actions) --}}
            <div class="ficha-cliente" style="margin-top:12px;">
                <div class="ficha-card" style="max-width:980px;margin:0 auto;padding:20px;background:linear-gradient(180deg,#fff9eb, #fffbe7);border-radius:14px;box-shadow:0 8px 30px rgba(0,0,0,0.06);">
                    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                        <h2 style="margin:0;font-size:1.45rem;">Dados do cliente</h2>
                    </div>

                    <div class="cliente-dados-moderna" style="background:transparent;border-radius:10px;padding:18px 8px 6px 8px;margin-top:16px;">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px 18px;align-items:center">
                                <div style="text-align:center"><strong>BI/NIF:</strong><div style="margin-top:6px;font-size:1.05rem">{{ $cliente->bi ?? '-' }}</div></div>
                                <div style="text-align:center"><strong>Nome:</strong><div style="margin-top:6px;font-size:1.05rem">{{ $cliente->nome }}</div></div>
                            <div style="text-align:center"><strong>Email:</strong><div style="margin-top:6px;font-size:1.05rem">{{ $cliente->email ?? '-' }}</div></div>
                            <div style="text-align:center"><strong>Contacto (WhatsApp):</strong><div style="margin-top:6px;font-size:1.05rem">{{ $cliente->contato ?? '-' }}</div></div>
                            <div style="text-align:center;grid-column:1/-1"><strong>Site MikroTik:</strong><div style="margin-top:6px;font-size:1.05rem">{{ $cliente->mikrotikSite?->nome ?? '—' }}</div></div>
                        </div>
                    </div>
                    {{-- estilos movidos para resources/css/clientes.css (importados via resources/css/app.css) --}}
                    <!-- cliente-dados-moderna already contains the display block above; duplicate removed -->
                </div>

                @php
                    $siteId        = $cliente->mikrotikSite?->id;
                    $dropsFixos    = collect($scheduledDrops ?? [])->where('tipo', 'fixo')->values()->all();
                    $dropNocturno  = collect($scheduledDrops ?? [])->where('tipo', 'nocturno')->first();
                @endphp
                @if(!empty($dropsFixos) || $dropNocturno)
                <div id="scheduledDropBanner" style="max-width:980px;margin:14px auto 0;padding:14px 18px;background:#fff8ec;border:1.5px solid #f5a623;border-radius:12px;">
                    <div style="display:flex;gap:14px;align-items:flex-start;">
                        <span style="font-size:1.5rem;flex-shrink:0;">⚠️</span>
                        <div style="font-size:.92rem;color:#7a5200;flex:1;">
                            @if(!empty($dropsFixos))
                            <strong style="font-size:.97rem;color:#b36b00;">Possível tarefa agendada no router do ISP</strong><br>
                            O sistema detectou quedas recorrentes sempre no mesmo horário nos últimos 30 dias.
                            Causa provável: regra no <em>System → Scheduler</em> do router MikroTik a desactivar o PPPoE neste horário.<br>
                            <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                                @foreach($dropsFixos as $drop)
                                    <span style="background:#fff;border:1px solid #f5a623;border-radius:8px;padding:4px 12px;font-weight:600;">
                                        {{ $drop['username'] }} — {{ $drop['horario'] }}h
                                        <span style="color:#aaa;font-weight:400;">({{ $drop['dias'] }} dias / {{ $drop['percentagem'] }}%)</span>
                                    </span>
                                @endforeach
                                @if($siteId)
                                <button onclick="verScheduler({{ $siteId }}, '{{ implode(',', array_column($dropsFixos, 'horario')) }}')"
                                    style="background:#f5a623;color:#fff;border:none;border-radius:8px;padding:6px 16px;font-size:.88rem;font-weight:700;cursor:pointer;margin-left:4px;">
                                    Gerir Scheduler
                                </button>
                                @endif
                            </div>
                            @else
                            <strong style="font-size:.97rem;color:#7a3c00;">Quedas concentradas no período nocturno</strong><br>
                            {{ $dropNocturno['percentagem'] }}% das quedas ocorrem entre as 20h e as 07h
                            ({{ $dropNocturno['dias'] }} noites distintas nos últimos 30 dias).<br>
                            <span style="font-size:.83rem;color:#8a5500;margin-top:4px;display:inline-block;">
                                Causa provável: corte de energia (ENDE) sem UPS no router. Recomendar UPS ao cliente.
                            </span>
                            @if($siteId)
                            <div style="margin-top:8px;">
                                <button onclick="verScheduler({{ $siteId }}, '')"
                                    style="background:#e8eaf0;color:#555;border:none;border-radius:8px;padding:5px 14px;font-size:.85rem;font-weight:600;cursor:pointer;">
                                    Ver regras do Scheduler
                                </button>
                            </div>
                            @endif
                            @endif
                        </div>
                    </div>

                    {{-- Painel de regras do Scheduler (carregado via AJAX) --}}
                    <div id="schedulerPanel" style="display:none;margin-top:14px;border-top:1px solid #f5dba0;padding-top:12px;">
                        <div id="schedulerLoading" style="color:#b36b00;font-size:.88rem;">A carregar regras...</div>
                        <div id="schedulerRules"></div>
                    </div>
                </div>

                <script>
                var _schedulerOpen = false;
                function verScheduler(siteId, horarios) {
                    var panel = document.getElementById('schedulerPanel');
                    var loading = document.getElementById('schedulerLoading');
                    var rulesDiv = document.getElementById('schedulerRules');
                    if (_schedulerOpen) { panel.style.display = 'none'; _schedulerOpen = false; return; }
                    _schedulerOpen = true;
                    panel.style.display = 'block';
                    loading.style.display = 'block';
                    rulesDiv.innerHTML = '';

                    fetch('/mikrotik/sites/' + siteId + '/scheduler', {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        loading.style.display = 'none';
                        if (!data.ok || !data.rules || data.rules.length === 0) {
                            rulesDiv.innerHTML = '<em style="color:#aaa;font-size:.88rem;">Nenhuma regra de Scheduler encontrada no router.</em>';
                            return;
                        }
                        // Filtrar regras cujo horário coincide com as janelas detectadas
                        var janelas = horarios.split(',').map(function(h) { return h.trim(); });
                        var relevantes = data.rules.filter(function(r) {
                            if (!r.start_time) return false;
                            var parts = r.start_time.split(':');
                            var h = parts[0] || '00';
                            var m = parseInt(parts[1] || '0', 10);
                            var janela = h + ':' + (m < 30 ? '00' : '30');
                            return janelas.indexOf(janela) !== -1;
                        });
                        var toShow = relevantes.length > 0 ? relevantes : data.rules;
                        var html = '<table style="width:100%;border-collapse:collapse;font-size:.87rem;">';
                        html += '<thead><tr style="background:#fff8ec;">'
                             + '<th style="padding:6px 10px;text-align:left;border-bottom:1px solid #ffe6a0;">Nome</th>'
                             + '<th style="padding:6px 10px;text-align:left;border-bottom:1px solid #ffe6a0;">Horário</th>'
                             + '<th style="padding:6px 10px;text-align:left;border-bottom:1px solid #ffe6a0;">Intervalo</th>'
                             + '<th style="padding:6px 10px;text-align:left;border-bottom:1px solid #ffe6a0;">Script</th>'
                             + '<th style="padding:6px 10px;border-bottom:1px solid #ffe6a0;"></th>'
                             + '</tr></thead><tbody>';
                        toShow.forEach(function(r) {
                            var rowStyle = relevantes.length > 0 && relevantes.indexOf(r) !== -1
                                ? 'background:#fff3d4;' : '';
                            html += '<tr style="' + rowStyle + '">'
                                + '<td style="padding:6px 10px;">' + esc(r.name) + '</td>'
                                + '<td style="padding:6px 10px;font-weight:600;">' + esc(r.start_time) + '</td>'
                                + '<td style="padding:6px 10px;">' + esc(r.interval || '—') + '</td>'
                                + '<td style="padding:6px 10px;font-family:monospace;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="' + esc(r.on_event) + '">' + esc(r.on_event) + '</td>'
                                + '<td style="padding:6px 10px;">'
                                + '<button type="button" class="remove-scheduler-rule" data-rule-id="' + esc(r.id) + '" '
                                + 'style="background:#e05a4f;color:#fff;border:none;border-radius:6px;padding:4px 12px;font-size:.82rem;font-weight:700;cursor:pointer;">Remover</button>'
                                + '</td></tr>';
                        });
                        html += '</tbody></table>';
                        if (relevantes.length === 0 && data.rules.length > 0) {
                            html = '<div style="color:#aaa;font-size:.83rem;margin-bottom:8px;">Nenhuma regra exactamente neste horário. A mostrar todas as regras do router:</div>' + html;
                        }
                        rulesDiv.innerHTML = html;
                        rulesDiv.querySelectorAll('.remove-scheduler-rule').forEach(function(btn) {
                            btn.addEventListener('click', function() {
                                removerRegra(siteId, btn.dataset.ruleId, btn);
                            });
                        });
                    })
                    .catch(function() {
                        loading.style.display = 'none';
                        rulesDiv.innerHTML = '<em style="color:#c0392b;font-size:.88rem;">Erro ao conectar ao router.</em>';
                    });
                }

                function removerRegra(siteId, ruleId, btn) {
                    if (!confirm('Remover esta regra do Scheduler do router?')) return;
                    btn.disabled = true;
                    btn.textContent = '...';
                    fetch('/mikrotik/sites/' + siteId + '/scheduler/remove', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({ rule_id: ruleId })
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.ok) {
                            btn.closest('tr').remove();
                        } else {
                            btn.disabled = false;
                            btn.textContent = 'Remover';
                            alert('Falha ao remover regra. Verifique os logs.');
                        }
                    })
                    .catch(function() {
                        btn.disabled = false;
                        btn.textContent = 'Remover';
                        alert('Erro de rede.');
                    });
                }

                function esc(s) {
                    return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
                }
                </script>
                @endif

                    <form id="formEditarCliente" method="POST" action="{{ isset($cliente) ? route('clientes.update', $cliente->id) : '#' }}" class="form-editar-cliente-moderna" style="display:none;"
                        data-id="{{ $cliente->id ?? '' }}"
                        data-bi="{{ $cliente->bi ?? '' }}"
                        data-nome="{{ $cliente->nome ?? '' }}"
                        data-email="{{ $cliente->email ?? '' }}"
                        data-contato="{{ $cliente->contato ?? '' }}">
                    @csrf
                    @method('PUT')
                    <div class="form-editar-grid">
                        <div class="form-editar-campo">
                            <label for="editBI"><strong>BI/NIF:</strong></label>
                            <input type="text" id="editBI" name="bi" value="" required>
                        </div>
                        <div class="form-editar-campo">
                            <label for="editNome"><strong>Nome:</strong></label>
                            <input type="text" id="editNome" name="nome" value="" required>
                        </div>
                        <div class="form-editar-campo">
                            <label for="editEmail"><strong>Email:</strong></label>
                            <input type="email" id="editEmail" name="email" value="" required>
                        </div>
                        <div class="form-editar-campo">
                            <label for="editContato"><strong>Contacto (WhatsApp):</strong></label>
                            <input type="text" id="editContato" name="contato" value="" required>
                        </div>
                        <div class="form-editar-botoes">
                            <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                            <button type="button" id="btnCancelarEditar" class="btn btn-secondary" style="margin-left:12px;">Cancelar</button>
                            <span id="msgAtualizaCliente" style="margin-left:16px;font-weight:bold;"></span>
                        </div>
                    </div>
                </form>
                <style>
                .form-editar-cliente-moderna {
                    background: #fffbe7;
                    border-radius: 10px;
                    box-shadow: 0 2px 8px #0001;
                    padding: 24px 32px 18px 32px;
                    margin-bottom: 24px;
                    max-width: 900px;
                    margin-left: auto;
                    margin-right: auto;
                    transition: opacity 240ms ease, transform 240ms ease;
                    opacity: 1;
                    transform: translateY(0);
                }
                .form-editar-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr 1fr 1fr;
                    gap: 18px 24px;
                    align-items: end;
                }
                .form-editar-campo label {
                    display: block;
                    margin-bottom: 4px;
                    font-size: 1.08em;
                }
                .form-editar-campo input {
                    width: 100%;
                    padding: 7px 10px;
                    border-radius: 5px;
                    border: 1px solid #e0c36a;
                    font-size: 1.08em;
                }
                .form-editar-botoes {
                    grid-column: 1 / span 4;
                    display: flex;
                    align-items: center;
                    margin-top: 8px;
                }
                .form-editar-botoes .btn-primary {
                    background: #f7b500;
                    color: #fff;
                    font-size: 1.15em;
                    font-weight: bold;
                    border: none;
                    border-radius: 6px;
                    padding: 10px 38px;
                    transition: background 0.2s;
                }
                .form-editar-botoes .btn-primary:hover {
                    background: #e0a800;
                }
                .form-editar-cliente-moderna.closing {
                    opacity: 0;
                    transform: translateY(6px);
                }
                </style>
                <h3 style="margin-top:24px;">Equipamentos Instalados</h3>
                    <div style="display:flex;gap:8px;align-items:center;justify-content:center;width:100%;">
                    @unless(auth()->user()->isSocio())
                    <a href="{{ route('cliente_equipamento.create', $cliente->id) }}" class="btn btn-cta">Vincular Equipamento do Estoque</a>
                        <form action="{{ route('cliente.solicitar_devolucao', $cliente->id) }}" method="POST" style="display:inline-block;margin:0;">
                            @csrf
                            <input type="hidden" name="prazo_dias" value="7">
                            <button type="submit" class="btn btn-cta" onclick="return confirm('Confirmar solicitação de devolução para todos os equipamentos emprestados deste cliente?')">Solicitar Devolução</button>
                        </form>
                    @endunless
                </div>
                @php
                    $hasEquip = (isset($cliente->equipamentos) && $cliente->equipamentos->count());
                    $hasVincs = (isset($cliente->clienteEquipamentos) && $cliente->clienteEquipamentos->count());
                @endphp
                @if($hasEquip || $hasVincs)
                    <div class="estoque-tabela-moderna" style="background:#fff; border-radius:16px; box-shadow:0 2px 8px #0001; padding:18px 18px 8px 18px; margin-top:18px; overflow-x:auto;">
                        <table class="tabela-estoque-moderna" style="width:100%;border-collapse:separate; background:#fff; border-radius:8px; overflow:hidden;">
                            <thead>
                                <tr>
                                    <th style="text-align:center;vertical-align:middle;background:#fffbe7;color:#f7b500;font-weight:bold;font-size:1.09em;border-bottom:2px solid #ffe6a0;padding:14px 12px;">Marca</th>
                                    <th style="text-align:center;vertical-align:middle;background:#fffbe7;color:#f7b500;font-weight:bold;font-size:1.09em;border-bottom:2px solid #ffe6a0;padding:14px 12px;">Descrição</th>
                                    <th style="text-align:center;vertical-align:middle;background:#fffbe7;color:#f7b500;font-weight:bold;font-size:1.09em;border-bottom:2px solid #ffe6a0;padding:14px 12px;">Modelo</th>
                                    <th style="text-align:center;vertical-align:middle;background:#fffbe7;color:#f7b500;font-weight:bold;font-size:1.09em;border-bottom:2px solid #ffe6a0;padding:14px 12px;">Forma de Ligação</th>
                                    <th style="text-align:center;vertical-align:middle;background:#fffbe7;color:#f7b500;font-weight:bold;font-size:1.09em;border-bottom:2px solid #ffe6a0;padding:14px 12px;">Nº Série</th>
                                    <th style="text-align:center;vertical-align:middle;background:#fffbe7;color:#f7b500;font-weight:bold;font-size:1.09em;border-bottom:2px solid #ffe6a0;padding:14px 12px;">Morada</th>
                                    <th style="text-align:center;vertical-align:middle;background:#fffbe7;color:#f7b500;font-weight:bold;font-size:1.09em;border-bottom:2px solid #ffe6a0;padding:14px 12px;">Ponto de Referência</th>
                                    <th style="text-align:center;vertical-align:middle;background:#fffbe7;color:#f7b500;font-weight:bold;font-size:1.09em;border-bottom:2px solid #ffe6a0;padding:14px 12px;">Quantidade</th>
                                    <th style="text-align:center;vertical-align:middle;background:#fffbe7;color:#f7b500;font-weight:bold;font-size:1.09em;border-bottom:2px solid #ffe6a0;padding:14px 12px;">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($hasEquip)
                                    @foreach($cliente->equipamentos as $equipamento)
                                        <tr>
                                            <td style="text-align:center;vertical-align:middle;">{{ $equipamento->marca ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $equipamento->descricao ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $equipamento->modelo ?? '-' }}</td>
                                                <td style="text-align:center;vertical-align:middle;">-</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $equipamento->numero_serie ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $equipamento->morada ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $equipamento->ponto_referencia ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">1</td>
                                            <td></td>
                                        </tr>
                                    @endforeach
                                @endif

                                @if($hasVincs)
                                    @foreach($cliente->clienteEquipamentos as $v)
                                        @php $est = $v->equipamento; @endphp
                                        <tr>
                                            <td style="text-align:center;vertical-align:middle;">{{ $est->marca ?? $est->nome ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $est->descricao ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $est->modelo ?? '-' }}</td>
                                                <td style="text-align:center;vertical-align:middle;">{{ $v->forma_ligacao ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $est->numero_serie ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $v->morada ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $v->ponto_referencia ?? '-' }}</td>
                                            <td style="text-align:center;vertical-align:middle;">{{ $v->quantidade ?? 1 }}</td>
                                            <td style="white-space:nowrap;text-align:center;vertical-align:middle;">
                                                <a href="{{ route('cliente_equipamento.edit', [$cliente->id, $v->id]) }}" class="btn-icon btn-warning" title="Editar" aria-label="Editar">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                                </a>
                                                <form action="{{ route('cliente_equipamento.destroy', [$cliente->id, $v->id]) }}" method="POST" style="display:inline-block; margin-left:6px;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-icon btn-danger" title="Eliminar" aria-label="Eliminar" onclick="return confirm('Tem certeza que deseja remover este equipamento?')">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/></svg>
                                                    </button>
                                                </form>
                                                @if(isset($v->status) && $v->status === 'devolucao_solicitada')
                                                    <span class="badge" style="background:#f59e0b;color:#fff;margin-left:8px;padding:6px 8px;border-radius:6px;font-weight:700;">Devolução solicitada</span>
                                                        <form action="{{ route('cliente_equipamento.registrar_devolucao', [$cliente->id, $v->id]) }}" method="POST" style="display:inline-block; margin-left:6px;">
                                                            @csrf
                                                            <button type="submit" class="btn-icon btn-success" title="Registrar devolução" aria-label="Registrar devolução" onclick="return confirm('Registrar devolução recebida para este equipamento?')">
                                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                                                            </button>
                                                        </form>
                                                @else
                                                    @if(isset($v->status) && $v->status === 'emprestado')
                                                        <span class="badge" style="background:#f7b500;color:#fff;margin-left:8px;padding:6px 8px;border-radius:6px;font-weight:700;">Emprestado</span>
                                                    @endif
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                @else
                    <p>Nenhum equipamento cadastrado para este cliente.</p>
                @endif
    </div>

    {{-- Hidden CSRF holder for JS-driven forms/modal submissions -- ensure a fresh token is always present in the DOM --}}
    <form id="pageCsrfHolder" style="display:none;">
        @csrf
    </form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // small helper to avoid injecting HTML from server data
        function escapeHtml(unsafe) {
            if (unsafe === null || unsafe === undefined) return '';
            return String(unsafe)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
        const form = document.getElementById('formCliente');
        // (Formulário de cadastro de cliente agora abre em página separada)
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const nome = document.getElementById('nomeCliente').value;
                const email = document.getElementById('emailCliente').value;
                const contato = document.getElementById('contatoCliente').value;
                const bi = document.getElementById('biCliente').value;
                const token = document.querySelector('input[name="_token"]').value;

                fetch("{{ url('/clientes') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ nome, email, contato, bi })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // redireciona para a lista de clientes onde a mensagem de sucesso será exibida
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        } else {
                            window.location.href = "{{ url('/clientes') }}";
                        }
                        return;
                    }
                    if (data.errors) {
                        let msg = 'Erro ao cadastrar cliente:\n';
                        for (const [campo, mensagens] of Object.entries(data.errors)) {
                            msg += `${campo}: ${Array.isArray(mensagens) ? mensagens.join(', ') : mensagens}\n`;
                        }
                        alert(msg);
                        return;
                    }
                    if (data.message) {
                        alert(data.message);
                        return;
                    }
                    alert('Erro desconhecido ao cadastrar cliente.');
                })
                .catch(() => alert('Erro ao cadastrar cliente.'));
            });
        }

        // Exclusão de cliente (botões antigos) — abrir modal para confirmação com motivo
        document.querySelectorAll('.btn-excluir-cliente').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const id = this.getAttribute('data-id');
                if (!id) return;
                openDeleteModal(id);
            });
        });

        // Actions dropdown: toggle and delete handlers
        document.querySelectorAll('.actions-toggle').forEach(function(toggle) {
            toggle.addEventListener('click', function(e) {
                const id = this.getAttribute('aria-controls');
                const menu = document.getElementById(id);
                const expanded = this.getAttribute('aria-expanded') === 'true';
                // close any other open menus
                document.querySelectorAll('.actions-menu').forEach(m => { if (m !== menu) m.hidden = true; });
                document.querySelectorAll('.actions-toggle').forEach(t => { if (t !== this) t.setAttribute('aria-expanded','false'); });
                if (menu) {
                    menu.hidden = expanded; // toggle
                    this.setAttribute('aria-expanded', String(!expanded));
                }
                e.stopPropagation();
            });
        });

        // close menus on outside click
        document.addEventListener('click', function() {
            document.querySelectorAll('.actions-menu').forEach(m => m.hidden = true);
            document.querySelectorAll('.actions-toggle').forEach(t => t.setAttribute('aria-expanded','false'));
        });

        // Note: deletion from actions menu now uses modal-based flow below (openDeleteModal)
        // Edição completa do cliente
        @if(isset($cliente))
        const btnMostrarEditar = document.getElementById('btnMostrarEditar');
        const clienteDados = document.querySelector('.cliente-dados-moderna');
        function closeEditForm({removeHash = false} = {}) {
            const formEditarClienteEl = document.getElementById('formEditarCliente');
            const clienteDadosBlock = document.querySelector('.cliente-dados-moderna');
            if (!formEditarClienteEl) return;
            // apply closing class for fade
            formEditarClienteEl.classList.add('closing');
            setTimeout(() => {
                formEditarClienteEl.style.display = 'none';
                formEditarClienteEl.classList.remove('closing');
                // clear fields
                const editBIEl2 = document.getElementById('editBI');
                const editNomeEl2 = document.getElementById('editNome');
                const editEmailEl2 = document.getElementById('editEmail');
                const editContatoEl2 = document.getElementById('editContato');
                if (editBIEl2) editBIEl2.value = '';
                if (editNomeEl2) editNomeEl2.value = '';
                if (editEmailEl2) editEmailEl2.value = '';
                if (editContatoEl2) editContatoEl2.value = '';
                if (clienteDadosBlock) clienteDadosBlock.style.display = 'block';
                if (removeHash && history && history.replaceState) {
                    history.replaceState(null, null, window.location.pathname + window.location.search);
                }
            }, 240);
        }

        if (btnMostrarEditar) {
            btnMostrarEditar.addEventListener('click', function(e) {
                e.preventDefault();
                const formEditarClienteEl = document.getElementById('formEditarCliente');
                if (formEditarClienteEl && (formEditarClienteEl.style.display === 'none' || formEditarClienteEl.style.display === '')) {
                    // preenche os inputs com os valores atuais do cliente
                    const editBIEl = document.getElementById('editBI');
                    const editNomeEl = document.getElementById('editNome');
                    const editEmailEl = document.getElementById('editEmail');
                    const editContatoEl = document.getElementById('editContato');
                    if (editBIEl) editBIEl.value = formEditarClienteEl.dataset.bi || '';
                    if (editNomeEl) editNomeEl.value = formEditarClienteEl.dataset.nome || '';
                    if (editEmailEl) editEmailEl.value = formEditarClienteEl.dataset.email || '';
                    if (editContatoEl) editContatoEl.value = formEditarClienteEl.dataset.contato || '';
                    formEditarClienteEl.style.display = 'block';
                    if (clienteDados) clienteDados.style.display = 'none';
                    if (editNomeEl) editNomeEl.focus();
                    location.hash = 'formEditarCliente';
                } else if (formEditarClienteEl) {
                    closeEditForm({removeHash:false});
                }
            });
        }
        // Cancel button: fecha o form e limpa campos
                const btnCancelar = document.getElementById('btnCancelarEditar');
                if (btnCancelar) {
                    btnCancelar.addEventListener('click', function(e) {
                        e.preventDefault();
                        closeEditForm({removeHash:true});
                    });
                }
        }
        // Robust auto-open when arriving with #formEditarCliente (retries + hashchange)
        (function(){
            const tryOpenEditFromHash = (attemptsLeft = 6) => {
                if (location.hash !== '#formEditarCliente') return;
                const formEditarClienteEl = document.getElementById('formEditarCliente');
                if (!formEditarClienteEl) {
                    if (attemptsLeft > 0) {
                        setTimeout(() => tryOpenEditFromHash(attemptsLeft - 1), 120);
                    }
                    return;
                }
                // preencher campos antes de mostrar
                const editBIEl = document.getElementById('editBI');
                const editNomeEl = document.getElementById('editNome');
                const editEmailEl = document.getElementById('editEmail');
                const editContatoEl = document.getElementById('editContato');
                if (editBIEl) editBIEl.value = formEditarClienteEl.dataset.bi || '';
                if (editNomeEl) editNomeEl.value = formEditarClienteEl.dataset.nome || '';
                if (editEmailEl) editEmailEl.value = formEditarClienteEl.dataset.email || '';
                if (editContatoEl) editContatoEl.value = formEditarClienteEl.dataset.contato || '';
                formEditarClienteEl.style.display = 'block';
                try { if (typeof clienteDados !== 'undefined' && clienteDados) clienteDados.style.display = 'none'; } catch(e) {}
                if (editNomeEl) editNomeEl.focus();
                // ensure the element is visible to the user
                try { formEditarClienteEl.scrollIntoView({behavior:'smooth', block:'center'}); } catch(e) {}
            };

            // initial attempt on load
            tryOpenEditFromHash();
            // respond to hash changes
            window.addEventListener('hashchange', function(){ tryOpenEditFromHash(); });
        })();
        const formEditarCliente = document.getElementById('formEditarCliente');
        if (formEditarCliente) {
            formEditarCliente.addEventListener('submit', function(e) {
                e.preventDefault();
                const bi = document.getElementById('editBI').value;
                const nome = document.getElementById('editNome').value;
                const email = document.getElementById('editEmail').value;
                const contato = document.getElementById('editContato').value;
                const token = document.querySelector('input[name="_token"]').value;
                const clienteId = document.getElementById('formEditarCliente').dataset.id || null;
                const msgSpan = document.getElementById('msgAtualizaCliente');
                msgSpan.textContent = '';
                fetch(`/clientes/${clienteId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ bi, nome, email, contato })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        msgSpan.textContent = 'Dados atualizados com sucesso!';
                        msgSpan.style.color = 'green';
                        // update ficha (read-only block) with new data
                        const clienteDadosBlock = document.querySelector('.cliente-dados-moderna');
                        if (clienteDadosBlock) {
                            clienteDadosBlock.innerHTML = `
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px 18px;align-items:center">
                                    <div><div style="margin-top:6px">${escapeHtml(data.cliente.bi || '-')}</div></div>
                                    <div><strong>Nome:</strong><div style="margin-top:6px">${escapeHtml(data.cliente.nome || '-')}</div></div>
                                    <div><strong>Email:</strong><div style="margin-top:6px">${escapeHtml(data.cliente.email || '-')}</div></div>
                                    <div><strong>Contacto (WhatsApp):</strong><div style="margin-top:6px">${escapeHtml(data.cliente.contato || '-')}</div></div>
                                </div>
                            `;
                        }
                        // hide edit form, clear fields and remove hash
                        const formEditar = document.getElementById('formEditarCliente');
                        if (formEditar) {
                            formEditar.style.display = 'none';
                            const fbi = document.getElementById('editBI');
                            const fnome = document.getElementById('editNome');
                            const femail = document.getElementById('editEmail');
                            const fcont = document.getElementById('editContato');
                            if (fbi) fbi.value = '';
                            if (fnome) fnome.value = '';
                            if (femail) femail.value = '';
                            if (fcont) fcont.value = '';
                        }
                        if (history && history.replaceState) {
                            history.replaceState(null, null, window.location.pathname + window.location.search);
                        }
                    } else if (data.errors) {
                        let msg = 'Erro ao atualizar: ';
                        for (const [campo, mensagens] of Object.entries(data.errors)) {
                            msg += `${campo}: ${Array.isArray(mensagens) ? mensagens.join(', ') : mensagens} `;
                        }
                        msgSpan.textContent = msg;
                        msgSpan.style.color = 'red';
                    } else {
                        msgSpan.textContent = 'Erro desconhecido ao atualizar.';
                        msgSpan.style.color = 'red';
                    }
                })
                .catch(() => {
                    msgSpan.textContent = 'Erro ao atualizar.';
                    msgSpan.style.color = 'red';
                });
            });
        }
        @endif
    });

        /* --- Modal for delete confirmation (with reason) --- */
        // create modal HTML and append to body
        (function(){
            const modalHtml = `
            <div id="confirmDeleteModal" class="modal-overlay" aria-hidden="true">
              <div class="modal" role="dialog" aria-modal="true" aria-labelledby="confirmDeleteTitle">
                <h3 id="confirmDeleteTitle">Confirmar exclusão</h3>
                <p>Por favor, informe o motivo da exclusão (opcional) e confirme. Esta ação não pode ser desfeita.</p>
                <textarea id="deleteReason" placeholder="Motivo da exclusão (opcional)"></textarea>
                <div class="modal-actions">
                  <button id="btnCancelDelete" class="btn btn-cancel">Cancelar</button>
                  <button id="btnConfirmDelete" class="btn btn-confirm">Excluir</button>
                </div>
              </div>
            </div>`;
            document.body.insertAdjacentHTML('beforeend', modalHtml);
        })();

        const confirmModal = document.getElementById('confirmDeleteModal');
        const btnCancelDelete = document.getElementById('btnCancelDelete');
        const btnConfirmDelete = document.getElementById('btnConfirmDelete');
        const deleteReasonEl = document.getElementById('deleteReason');
        let deleteTargetId = null;

        function openDeleteModal(id){
            deleteTargetId = id;
            deleteReasonEl.value = '';
            confirmModal.classList.add('active');
            confirmModal.setAttribute('aria-hidden','false');
            deleteReasonEl.focus();
        }
        function closeDeleteModal(){
            confirmModal.classList.remove('active');
            confirmModal.setAttribute('aria-hidden','true');
            deleteTargetId = null;
        }

        if (btnCancelDelete) btnCancelDelete.addEventListener('click', function(e){ e.preventDefault(); closeDeleteModal(); });

        if (btnConfirmDelete) btnConfirmDelete.addEventListener('click', function(e){
            e.preventDefault();
            if (!deleteTargetId) { closeDeleteModal(); return; }
            const reason = deleteReasonEl.value || '';
            // create a form to submit as POST with _method=DELETE for maximum compatibility
            // Try to get CSRF token from a hidden input first, then from the meta tag (layout)
            const metaTokenEl = document.querySelector('meta[name="csrf-token"]');
            const hiddenTokenInput = document.querySelector('input[name="_token"]');
            const token = (metaTokenEl && metaTokenEl.getAttribute('content')) || (hiddenTokenInput && hiddenTokenInput.value) || null;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/clientes/${deleteTargetId}`;
            form.style.display = 'none';

            if (token) {
                const t = document.createElement('input'); t.type = 'hidden'; t.name = '_token'; t.value = token; form.appendChild(t);
            }
            const m = document.createElement('input'); m.type = 'hidden'; m.name = '_method'; m.value = 'DELETE'; form.appendChild(m);
            const r = document.createElement('input'); r.type = 'hidden'; r.name = 'reason'; r.value = reason; form.appendChild(r);
            document.body.appendChild(form);
            form.submit();
        });

        // wire modal to old and new delete buttons
        document.querySelectorAll('.btn-excluir-cliente, .actions-delete').forEach(function(btn){
            btn.addEventListener('click', function(e){
                e.stopPropagation();
                const id = this.getAttribute('data-id');
                if (!id) return;
                openDeleteModal(id);
            });
        });

        // Expose a robust global function to open/close the client edit form.
        // This is called by the inline onclick on the Edit button to avoid cases
        // where other JS listeners fail to attach.
        window.showClientEditForm = function(e) {
            if (e && e.preventDefault) e.preventDefault();
            const formEditarClienteEl = document.getElementById('formEditarCliente');
            const clienteDadosBlock = document.querySelector('.cliente-dados-moderna');
            if (!formEditarClienteEl) return false;
            // toggle visibility
            if (formEditarClienteEl.style.display === 'none' || formEditarClienteEl.style.display === '') {
                // populate from data-* attributes
                const editBIEl = document.getElementById('editBI');
                const editNomeEl = document.getElementById('editNome');
                const editEmailEl = document.getElementById('editEmail');
                const editContatoEl = document.getElementById('editContato');
                if (editBIEl) editBIEl.value = formEditarClienteEl.dataset.bi || '';
                if (editNomeEl) editNomeEl.value = formEditarClienteEl.dataset.nome || '';
                if (editEmailEl) editEmailEl.value = formEditarClienteEl.dataset.email || '';
                if (editContatoEl) editContatoEl.value = formEditarClienteEl.dataset.contato || '';
                formEditarClienteEl.style.display = 'block';
                if (clienteDadosBlock) clienteDadosBlock.style.display = 'none';
                if (editNomeEl) editNomeEl.focus();
                try { location.hash = 'formEditarCliente'; } catch (err) {}
                return true;
            }
            // otherwise close
            formEditarClienteEl.classList.add('closing');
            setTimeout(() => {
                formEditarClienteEl.style.display = 'none';
                formEditarClienteEl.classList.remove('closing');
                if (clienteDadosBlock) clienteDadosBlock.style.display = 'block';
                if (history && history.replaceState) history.replaceState(null, null, window.location.pathname + window.location.search);
            }, 220);
            return true;
        };
</script>

@endpush
@endif
@endsection
