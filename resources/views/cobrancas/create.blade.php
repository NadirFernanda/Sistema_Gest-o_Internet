@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

@section('content')
<div class="estoque-container-moderna cobrancas-form-page">

    @php $isEdit = isset($cobranca); @endphp

    @include('layouts.partials.clientes-hero', [
        'title'    => $isEdit ? 'Editar Cobrança' : 'Nova Cobrança',
        'subtitle' => $isEdit ? 'Actualizar dados da cobrança' : 'Registar nova cobrança',
        'heroCtAs' => '<a href="'.route('cobrancas.index').'" class="btn btn-ghost">← Cobranças</a>',
    ])

    <div class="sg-form-layout">

        @if($errors->any())
            <div class="pf-alert pf-alert--warn">
                <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ $isEdit ? route('cobrancas.update', $cobranca->id) : route('cobrancas.store') }}"
              method="POST">
            @csrf
            @if($isEdit) @method('PUT') @endif

            {{-- ── Card 1: Cliente ── --}}
            <div class="pf-card">
                <div class="pf-card__header">
                    <div class="pf-card__step">1</div>
                    <div class="pf-card__title">Cliente</div>
                </div>
                <div class="pf-field">
                    <label class="pf-label" for="cliente_id">Selecionar cliente <span style="color:#e05a4f">*</span></label>
                    <select name="cliente_id" id="cliente_id" class="pf-select" required>
                        <option value="">— Escolher cliente —</option>
                        @foreach($clientes as $cliente)
                            <option value="{{ $cliente->id }}"
                                {{ (old('cliente_id') ?? ($cobranca->cliente_id ?? null)) == $cliente->id ? 'selected' : '' }}>
                                {{ $cliente->nome }}
                            </option>
                        @endforeach
                    </select>
                    @error('cliente_id') <div class="field-err">{{ $message }}</div> @enderror
                </div>

                <div class="pf-field" id="plano_id_wrap" style="display:none;">
                    <label class="pf-label" for="plano_id">Plano a renovar</label>
                    <select name="plano_id" id="plano_id" class="pf-select">
                        <option value="">— Escolher plano —</option>
                    </select>
                    <div class="field-hint">Ao marcar a cobrança como paga, escolha o plano que este pagamento renova.</div>
                    @error('plano_id') <div class="field-err">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- ── Card 2: Cobrança ── --}}
            <div class="pf-card">
                <div class="pf-card__header">
                    <div class="pf-card__step">2</div>
                    <div class="pf-card__title">Detalhe da cobrança</div>
                </div>

                <div class="pf-field">
                    <label class="pf-label" for="descricao">Descrição <span style="color:#e05a4f">*</span></label>
                    <input type="text" name="descricao" id="descricao" class="pf-input"
                           placeholder="Ex: Mensalidade de Junho 2026"
                           value="{{ old('descricao', $cobranca->descricao ?? '') }}" required>
                    @error('descricao') <div class="field-err">{{ $message }}</div> @enderror
                </div>

                <div class="pf-field">
                    <label class="pf-label" for="valor">Valor (Kz) <span style="color:#e05a4f">*</span></label>
                    <input type="number" step="0.01" min="0" name="valor" id="valor" class="pf-input"
                           placeholder="0,00"
                           value="{{ old('valor', $cobranca->valor ?? '') }}" required>
                    @error('valor') <div class="field-err">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- ── Card 3: Datas & Estado ── --}}
            <div class="pf-card">
                <div class="pf-card__header">
                    <div class="pf-card__step">3</div>
                    <div class="pf-card__title">Datas e estado</div>
                </div>

                <div class="pf-grid-2">
                    <div class="pf-field">
                        <label class="pf-label" for="data_vencimento">Vencimento <span style="color:#e05a4f">*</span></label>
                        <input type="date" name="data_vencimento" id="data_vencimento" class="pf-input"
                               value="{{ old('data_vencimento', isset($cobranca) ? $cobranca->data_vencimento : '') }}" required>
                        @error('data_vencimento') <div class="field-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="pf-field">
                        <label class="pf-label" for="data_pagamento">Data de pagamento</label>
                        <input type="date" name="data_pagamento" id="data_pagamento" class="pf-input"
                               value="{{ old('data_pagamento', $cobranca->data_pagamento ?? '') }}">
                        <div class="field-hint">Preencher quando pago</div>
                        @error('data_pagamento') <div class="field-err">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="pf-field" style="margin-top:4px;">
                    <label class="pf-label">Estado <span style="color:#e05a4f">*</span></label>
                    @php $currentStatus = old('status', $cobranca->status ?? 'pendente'); @endphp
                    <div class="status-pills">
                        @foreach(['pendente' => 'Pendente', 'pago' => 'Pago', 'atrasado' => 'Atrasado'] as $val => $label)
                            <label class="status-pill pill-{{ $val }} {{ $currentStatus == $val ? 'selected' : '' }}">
                                <input type="radio" name="status" value="{{ $val }}"
                                       {{ $currentStatus == $val ? 'checked' : '' }} required>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('status') <div class="field-err">{{ $message }}</div> @enderror
                </div>
            </div>

            <button type="submit" class="pf-submit">
                {{ $isEdit ? 'Guardar alterações' : 'Registar cobrança' }}
            </button>
        </form>

    </div>
</div>

@push('scripts')
<script>
document.querySelectorAll('.status-pill').forEach(function (pill) {
    pill.addEventListener('click', function () {
        document.querySelectorAll('.status-pill').forEach(function (p) { p.classList.remove('selected'); });
        pill.classList.add('selected');
    });
});

// Carregar planos do cliente seleccionado
var clienteSel  = document.getElementById('cliente_id');
var planoSel    = document.getElementById('plano_id');
var planoWrap   = document.getElementById('plano_id_wrap');
var prePlanoId  = '{{ old('plano_id', $cobranca->plano_id ?? '') }}';

function atualizarObrigatoriedadePlano() {
    var pago = document.querySelector('input[name="status"]:checked')?.value === 'pago';
    planoSel.required = pago && planoWrap.style.display !== 'none';
}

function carregarPlanos(clienteId) {
    if (!clienteId) { planoWrap.style.display = 'none'; return; }
    fetch('/clientes/' + clienteId + '/planos-json', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(planos) {
            planoSel.innerHTML = '<option value="">— Escolher plano —</option>';
            planos.forEach(function(p) {
                var opt = document.createElement('option');
                opt.value = p.id;
                var label = p.localizacao ? p.nome + ' · ' + p.localizacao : p.nome;
                opt.textContent = label + ' — ' + p.estado + ' (vence ' + (p.proxima_renovacao || '?') + ')';
                if (String(p.id) === String(prePlanoId)) opt.selected = true;
                planoSel.appendChild(opt);
            });
            planoWrap.style.display = planos.length > 1 ? 'block' : 'none';
            if (planos.length === 1 && !prePlanoId) {
                planoSel.value = planos[0].id;
            }
            atualizarObrigatoriedadePlano();
        })
        .catch(function() { planoWrap.style.display = 'none'; atualizarObrigatoriedadePlano(); });
}

clienteSel.addEventListener('change', function() { carregarPlanos(this.value); });
document.querySelectorAll('input[name="status"]').forEach(function(radio) {
    radio.addEventListener('change', atualizarObrigatoriedadePlano);
});
if (clienteSel.value) carregarPlanos(clienteSel.value);
</script>
@endpush
@endsection
