

{{-- Flash / validation messages --}}
@if(session('success'))
    <div class="pf-alert pf-alert--success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="pf-alert pf-alert--error">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="pf-alert pf-alert--warn">
        <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
@endif

@php
    $editMode = $editMode ?? false;
    $formPlano = $editMode
        ? route('planos.update', $plano->id)
        : route('planos.store');
    $clientePreSel = old('cliente_id', $editMode ? $plano->cliente_id : ($preClienteId ?? null));
@endphp
<form id="formPlano" method="POST" action="{{ $formPlano }}" data-no-ajax="1">
    @csrf
    @if($editMode)
        @method('PUT')
    @endif

    {{-- Hidden fields: populated by JS from template, used/overridden server-side --}}
    <input type="hidden" id="nomePlano"      name="nome">
    <input type="hidden" id="descricaoPlano" name="descricao">
    <input type="hidden" id="precoPlano"     name="preco">
    <input type="hidden" id="cicloPlano"     name="ciclo">

    {{-- ── Card 1: Tipo ── --}}
    <div class="pf-card">
        <div class="pf-card__header">
            <div class="pf-card__step">1</div>
            <div class="pf-card__title">Tipo de serviço</div>
        </div>
        <div class="tipo-pills" id="tipoPills">
            @foreach(['familiar' => 'Familiar', 'institucional' => 'Institucional', 'empresarial' => 'Empresarial', 'site' => 'Site'] as $val => $label)
                <label class="tipo-pill {{ old('tipo', $editMode ? $plano->tipo : null) == $val ? 'selected' : '' }}">
                    <input type="radio" name="tipo" value="{{ $val }}" {{ old('tipo', $editMode ? $plano->tipo : null) == $val ? 'checked' : '' }} required>
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </div>

    {{-- ── Card 2: Modelo ── --}}
    <div class="pf-card">
        <div class="pf-card__header">
            <div class="pf-card__step">2</div>
            <div class="pf-card__title">Modelo de plano</div>
        </div>
        <div class="pf-field">
            <label class="pf-label" for="templateSelector">Selecionar modelo <span style="color:#e05a4f">*</span></label>
            <select id="templateSelector" name="template_id" class="pf-select" required>
                <option value="" disabled {{ old('template_id', $editMode ? $plano->template_id : null) ? '' : 'selected' }}>— Escolher modelo —</option>
            </select>
        </div>

        {{-- Resumo do modelo seleccionado --}}
        <div class="tpl-summary" id="tplSummary">
            <div class="tpl-summary__name" id="tplName">—</div>
            <div class="tpl-summary__chips">
                <span class="tpl-chip" id="tplPreco">—</span>
                <span class="tpl-chip" id="tplCiclo">— dias</span>
            </div>
            <div class="tpl-desc" id="tplDesc"></div>
        </div>
    </div>

    {{-- ── Card 3: Contrato ── --}}
    <div class="pf-card">
        <div class="pf-card__header">
            <div class="pf-card__step">3</div>
            <div class="pf-card__title">Dados do contrato</div>
        </div>

        <div class="pf-field">
            <label class="pf-label" for="clientePlano">
                Cliente <span style="color:#e05a4f">*</span>
                <button type="button" id="reloadClientesBtn" class="reload-btn" title="Recarregar lista">↺</button>
            </label>
            <select id="clientePlano" name="cliente_id" class="pf-select" required>
                <option value="">Selecionar cliente…</option>
                @if($clientePreSel)
                    @php $oldCliente = \App\Models\Cliente::find($clientePreSel); @endphp
                    @if($oldCliente)
                        <option value="{{ $oldCliente->id }}" selected>
                            {{ $oldCliente->nome }}{{ $oldCliente->bi ? ' — '.$oldCliente->bi : '' }}
                        </option>
                    @endif
                @endif
            </select>
            <div id="clientesLoadStatus" style="font-size:11px;color:#aaa;margin-top:4px;display:none;"></div>
        </div>

        {{-- Aviso de planos existentes + campo de username PPPoE --}}
        <div id="planosExistentesWrap" style="display:none;">
            <div id="planosExistentesAlerta" class="pf-alert pf-alert--warn" style="margin-bottom:12px;"></div>
        </div>

        <div class="pf-field">
            <label class="pf-label" for="localizacaoPlano">Localização / Identificação</label>
            <input type="text" id="localizacaoPlano" name="localizacao" class="pf-input"
                   placeholder="Ex: Casa principal, Casa do Zango, Escritório…"
                   value="{{ old('localizacao', $editMode ? $plano->localizacao : '') }}">
            <div style="font-size:.78rem;color:#aaa;margin-top:5px;">Distingue este plano quando o cliente tem ligações em vários locais.</div>
        </div>

        <div class="pf-field" id="usernameWrap" style="display:none;">
            <label class="pf-label" for="mikrotikUsername">Username PPPoE</label>
            <input type="text" id="mikrotikUsername" name="mikrotik_username" class="pf-input"
                   placeholder="Ex: 924123456_2"
                   value="{{ old('mikrotik_username', $editMode ? $plano->mikrotik_username : '') }}">
            <div id="usernameHint" style="font-size:.78rem;color:#aaa;margin-top:5px;">
                Este cliente já tem plano(s) activo(s). Introduz um username diferente para esta ligação.
            </div>
            <div id="usernameConflito" style="font-size:.78rem;color:#c0392b;margin-top:5px;display:none;">
                Atenção: este username já está a ser usado por outro plano activo deste cliente.
            </div>
        </div>

        <div class="pf-grid-2">
            <div class="pf-field">
                <label class="pf-label" for="dataAtivacaoPlano">{{ $editMode ? 'Data inicial de activação' : 'Data de activação' }} <span style="color:#e05a4f">*</span></label>
                <input type="date" id="dataAtivacaoPlano" name="data_ativacao" class="pf-input" required
                       value="{{ old('data_ativacao', $editMode ? optional($plano->data_ativacao)->format('Y-m-d') : date('Y-m-d')) }}">
                @if($editMode)
                    <div class="field-hint">Início do contrato; não altera a próxima renovação.</div>
                @endif
            </div>
            <div class="pf-field">
                <label class="pf-label" for="estadoPlano">Estado <span style="color:#e05a4f">*</span></label>
                <select id="estadoPlano" name="estado" class="pf-select" required>
                    <option value="">Escolher estado</option>
                    <option value="Ativo"      {{ old('estado', $editMode ? $plano->estado : 'Ativo') == 'Ativo'      ? 'selected' : '' }}>Ativo</option>
                    <option value="Em aviso"   {{ old('estado', $editMode ? $plano->estado : null) == 'Em aviso'   ? 'selected' : '' }}>Em aviso</option>
                    <option value="Suspenso"   {{ old('estado', $editMode ? $plano->estado : null) == 'Suspenso'   ? 'selected' : '' }}>Suspenso</option>
                    <option value="Cancelado"  {{ old('estado', $editMode ? $plano->estado : null) == 'Cancelado'  ? 'selected' : '' }}>Cancelado</option>
                </select>
            </div>
        </div>
        @if($editMode)
            <div class="pf-field">
                <label class="pf-label" for="proximaRenovacaoPlano">Próxima renovação</label>
                <input type="date" id="proximaRenovacaoPlano" name="proxima_renovacao" class="pf-input"
                       value="{{ old('proxima_renovacao', optional($plano->proxima_renovacao)->format('Y-m-d')) }}">
                <div class="field-hint">Avança automaticamente quando uma cobrança é marcada como paga. Corrija esta data apenas com base no histórico do contrato.</div>
                @error('proxima_renovacao') <div class="field-err">{{ $message }}</div> @enderror
            </div>
        @endif
    </div>

    <button type="submit" class="pf-submit" id="btnSubmit">{{ $editMode ? 'Guardar alterações' : 'Cadastrar Plano' }}</button>

</form>

<script>
(function () {
    var editingPlan = @json($editMode);
    var currentPlanId = @json($editMode ? $plano->id : null);

    /* ── Tipo pills ─────────────────────────────────────────── */
    document.querySelectorAll('.tipo-pill').forEach(function (pill) {
        pill.addEventListener('click', function () {
            document.querySelectorAll('.tipo-pill').forEach(function (p) { p.classList.remove('selected'); });
            pill.classList.add('selected');
        });
    });

    /* ── Template selector ──────────────────────────────────── */
    var tplSelect  = document.getElementById('templateSelector');
    var tplSummary = document.getElementById('tplSummary');
    var tplName    = document.getElementById('tplName');
    var tplPreco   = document.getElementById('tplPreco');
    var tplCiclo   = document.getElementById('tplCiclo');
    var tplDesc    = document.getElementById('tplDesc');

    function loadTemplates() {
        fetch('{{ route('plan-templates.list.json') }}')
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (list) {
                tplSelect.querySelectorAll('option:not([value=""])').forEach(function (o) { o.remove(); });
                list.forEach(function (t) {
                    var opt = document.createElement('option');
                    opt.value = t.id;
                    opt.textContent = t.name + (t.preco ? ' — Kz ' + Number(t.preco).toLocaleString('pt-AO', { minimumFractionDigits: 2 }) : '');
                    tplSelect.appendChild(opt);
                });
                @if($editMode)
                    tplSelect.value = '{{ old('template_id', $plano->template_id) }}';
                    tplSelect.dispatchEvent(new Event('change'));
                @endif
            })
            .catch(function (err) { console.error('Falha ao carregar modelos', err); });
    }

    tplSelect.addEventListener('change', function () {
        var id = this.value;
        if (!id) { tplSummary.classList.remove('visible'); return; }

        fetch('/plan-templates/' + id + '/json')
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (t) {
                /* Preencher campos hidden */
                document.getElementById('nomePlano').value      = t.name        || '';
                document.getElementById('descricaoPlano').value = t.description || '';
                document.getElementById('precoPlano').value     = t.preco       ? Number(t.preco).toFixed(2) : '';
                document.getElementById('cicloPlano').value     = t.ciclo       || '';

                /* Actualizar estado se o template tiver default */
                if (!editingPlan && t.estado) document.getElementById('estadoPlano').value = t.estado;

                /* Auto-selecionar tipo baseado no template */
                if (t.tipo) {
                    var tipoRadio = document.querySelector('input[name="tipo"][value="' + t.tipo + '"]');
                    if (tipoRadio) {
                        tipoRadio.checked = true;
                        document.querySelectorAll('.tipo-pill').forEach(function (p) { p.classList.remove('selected'); });
                        tipoRadio.closest('.tipo-pill').classList.add('selected');
                    }
                }

                /* Mostrar resumo */
                tplName.textContent  = t.name || '—';
                tplPreco.textContent = t.preco
                    ? 'Kz ' + Number(t.preco).toLocaleString('pt-AO', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                    : '—';
                tplCiclo.textContent = (t.ciclo || '—') + ' dias';
                tplDesc.textContent  = t.description || '';
                tplSummary.classList.add('visible');
            })
            .catch(function (err) { console.error('Falha ao carregar modelo', err); });
    });

    loadTemplates();

    /* ── Clientes ────────────────────────────────────────────── */
    var clienteSel  = document.getElementById('clientePlano');
    var clienteSts  = document.getElementById('clientesLoadStatus');
    var reloadBtn   = document.getElementById('reloadClientesBtn');
    var preSelId    = '{{ $clientePreSel ?? '' }}';

    function loadClientes() {
        if (clienteSts) { clienteSts.textContent = 'A carregar…'; clienteSts.style.display = 'block'; }
        fetch('{{ route('clientes.search.json') }}', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (list) {
                var choicesInst = window._choicesMap && window._choicesMap['clientePlano'];
                if (choicesInst) {
                    var choices = list.map(function (c) {
                        return { value: String(c.id), label: c.nome + (c.bi ? ' — ' + c.bi : ''), selected: String(c.id) === String(preSelId) };
                    });
                    choicesInst.clearChoices();
                    choicesInst.setChoices(choices, 'value', 'label', true);
                    if (preSelId) choicesInst.setChoiceByValue(String(preSelId));
                } else {
                    var cur = clienteSel.value;
                    Array.from(clienteSel.options).slice(1).forEach(function (o) { o.remove(); });
                    list.forEach(function (c) {
                        var opt = document.createElement('option');
                        opt.value = c.id;
                        opt.textContent = c.nome + (c.bi ? ' — ' + c.bi : '');
                        if (String(c.id) === String(preSelId)) opt.selected = true;
                        clienteSel.appendChild(opt);
                    });
                    if (cur) clienteSel.value = cur;
                }
                if (clienteSts) clienteSts.style.display = 'none';
            })
            .catch(function () {
                if (clienteSts) { clienteSts.textContent = 'Erro ao carregar. Clique ↺'; clienteSts.style.display = 'block'; }
            });
    }

    if (reloadBtn) reloadBtn.addEventListener('click', loadClientes);
    loadClientes();

    /* ── Planos existentes do cliente ───────────────────────── */
    var planosWrap     = document.getElementById('planosExistentesWrap');
    var planosAlerta   = document.getElementById('planosExistentesAlerta');
    var usernameWrap   = document.getElementById('usernameWrap');
    var usernameInput  = document.getElementById('mikrotikUsername');
    var usernameHint   = document.getElementById('usernameHint');
    var usernameConf   = document.getElementById('usernameConflito');
    var planosActivos  = []; // cache dos planos carregados

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function verificarUsernameConflito() {
        var val = (usernameInput.value || '').trim().toLowerCase();
        if (!val || planosActivos.length === 0) { usernameConf.style.display = 'none'; return; }
        var conflito = planosActivos.some(function (p) {
            return (p.mikrotik_username || '').toLowerCase() === val;
        });
        usernameConf.style.display = conflito ? 'block' : 'none';
    }

    usernameInput.addEventListener('input', verificarUsernameConflito);

    function carregarPlanosDoCliente(clienteId) {
        if (!clienteId) {
            planosWrap.style.display = 'none';
            usernameWrap.style.display = 'none';
            planosActivos = [];
            return;
        }
        fetch('/clientes/' + clienteId + '/planos-json', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (planos) {
                var ativos = planos.filter(function (p) {
                    return p.estado !== 'Cancelado' && String(p.id) !== String(currentPlanId);
                });
                planosActivos = ativos;

                if (ativos.length === 0) {
                    planosWrap.style.display = 'none';
                    usernameWrap.style.display = editingPlan ? 'block' : 'none';
                    if (usernameHint) usernameHint.style.display = 'none';
                    usernameConf.style.display = 'none';
                    return;
                }

                // Mostrar aviso com lista de planos existentes
                var linhas = ativos.map(function (p) {
                    var label = p.localizacao ? escapeHtml(p.nome) + ' — ' + escapeHtml(p.localizacao) : escapeHtml(p.nome);
                    var user  = p.mikrotik_username ? ' <code style="background:#f0d9a8;padding:1px 6px;border-radius:4px;font-size:.82em;">' + escapeHtml(p.mikrotik_username) + '</code>' : '';
                    var estado = '<span style="color:' + (p.estado === 'Ativo' ? '#1a6b3d' : '#922b21') + '">' + escapeHtml(p.estado) + '</span>';
                    return '<li>' + label + ' · ' + estado + user + '</li>';
                });
                var outrosPlanos = ativos.length === 1 ? ' outro plano:' : ' outros planos:';
                planosAlerta.innerHTML = '<strong>Este cliente já tem ' + ativos.length + outrosPlanos + '</strong><ul style="margin:6px 0 0;padding-left:18px;">' + linhas.join('') + '</ul><div style="margin-top:8px;font-size:.82rem;">Usa uma Localização e um Username PPPoE diferentes para cada ligação.</div>';
                planosWrap.style.display = 'block';
                usernameWrap.style.display = 'block';
                if (usernameHint) usernameHint.style.display = 'block';
                verificarUsernameConflito();
            })
            .catch(function () {
                planosWrap.style.display = 'none';
                usernameWrap.style.display = 'none';
            });
    }

    clienteSel.addEventListener('change', function () {
        carregarPlanosDoCliente(this.value);
    });

    // Carregar logo se cliente pré-seleccionado
    if (preSelId) carregarPlanosDoCliente(preSelId);

})();
</script>
