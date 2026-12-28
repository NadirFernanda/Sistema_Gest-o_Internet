@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">

@endpush

@section('content')
<div class="estoque-container-moderna">

    @include('layouts.partials.clientes-hero', [
        'title'    => 'Novo Cliente',
        'subtitle' => 'Registo de novo assinante',
        'heroCtAs' => '<a href="'.route('clientes').'" class="btn btn-ghost">← Clientes</a>',
    ])

    <div class="sg-form-layout">

        @if(session('success'))
            <div class="pf-alert pf-alert--success">{{ session('success') }}</div>
        @endif

        @if(session('error_cliente_existente_id'))
            <div class="pf-alert pf-alert--warn" style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                <div style="flex:1;">
                    <strong>Cliente já registado:</strong> {{ session('error_cliente_existente_nome') }}<br>
                    <span style="font-size:.85rem;">Este BI já pertence a um cliente existente. Pode adicionar um novo plano directamente.</span>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="{{ route('planos.create', ['cliente_id' => session('error_cliente_existente_id')]) }}"
                       class="btn btn-primary">
                        + Adicionar plano
                    </a>
                    <a href="{{ route('clientes.show', session('error_cliente_existente_id')) }}"
                       class="btn btn-ghost">
                        Ver cliente
                    </a>
                </div>
            </div>
        @elseif(session('error'))
            <div class="pf-alert pf-alert--error">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="pf-alert pf-alert--warn">
                <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
            </div>
        @endif

        <form id="formClienteCreate" method="POST" action="{{ route('clientes.store') }}">
            @csrf

            {{-- ── Card 1: Identificação ── --}}
            <div class="pf-card">
                <div class="pf-card__header">
                    <div class="pf-card__step">1</div>
                    <div class="pf-card__title">Identificação</div>
                </div>

                <div class="pf-grid-2">
                    <div class="pf-field">
                        <label class="pf-label" for="bi_tipo">Tipo de documento <span style="color:#e05a4f">*</span></label>
                        <select id="bi_tipo" name="bi_tipo" class="pf-select" required>
                            <option value="BI"    {{ old('bi_tipo', 'BI') == 'BI'    ? 'selected' : '' }}>BI</option>
                            <option value="NIF"   {{ old('bi_tipo') == 'NIF'   ? 'selected' : '' }}>NIF</option>
                            <option value="Outro" {{ old('bi_tipo') == 'Outro' ? 'selected' : '' }}>Outro</option>
                        </select>
                        @error('bi_tipo') <div class="field-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="pf-field">
                        <label class="pf-label" for="bi_numero" id="labelBiNumero">BI <span style="color:#e05a4f">*</span></label>
                        <input id="bi_numero" name="bi_numero" type="text"
                               value="{{ old('bi_numero') }}"
                               placeholder="Número do documento"
                               class="pf-input" required>
                        @error('bi_numero') <div class="field-err">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div id="bi_tipo_outro_wrap" class="pf-field" style="display:none;">
                    <label class="pf-label" for="bi_tipo_outro">Especificar documento <span style="color:#e05a4f">*</span></label>
                    <input id="bi_tipo_outro" name="bi_tipo_outro" type="text"
                           value="{{ old('bi_tipo_outro') }}"
                           placeholder="Ex: Passaporte, Cartão Estrangeiro"
                           class="pf-input">
                    @error('bi_tipo_outro') <div class="field-err">{{ $message }}</div> @enderror
                </div>

                <div class="pf-field">
                    <label class="pf-label" for="nome">Nome completo <span style="color:#e05a4f">*</span></label>
                    <input id="nome" name="nome" type="text"
                           value="{{ old('nome') }}"
                           placeholder="Nome completo do cliente"
                           class="pf-input" required>
                    @error('nome') <div class="field-err">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- ── Card 2: Contactos ── --}}
            <div class="pf-card">
                <div class="pf-card__header">
                    <div class="pf-card__step">2</div>
                    <div class="pf-card__title">Contactos</div>
                </div>

                <div class="pf-grid-2">
                    <div class="pf-field">
                        <label class="pf-label" for="contato">Contacto (WhatsApp) <span style="color:#e05a4f">*</span></label>
                        <input id="contato" name="contato" type="text"
                               value="{{ old('contato') }}"
                               placeholder="+244 9XX XXX XXX"
                               class="pf-input" required>
                        <div class="field-hint">Usado como username MikroTik</div>
                        @error('contato') <div class="field-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="pf-field">
                        <label class="pf-label" for="email">Email <span style="color:#e05a4f">*</span></label>
                        <input id="email" name="email" type="email"
                               value="{{ old('email') }}"
                               placeholder="email@exemplo.com"
                               class="pf-input" required>
                        @error('email') <div class="field-err">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            {{-- ── Card 3: Site MikroTik ── --}}
            <div class="pf-card">
                <div class="pf-card__header">
                    <div class="pf-card__step">3</div>
                    <div class="pf-card__title">Site MikroTik</div>
                </div>

                @if($sites->isNotEmpty())
                    <div class="pf-field pf-site-field">
                        <label class="pf-label" for="mikrotik_site_id">Atribuir ao site</label>
                        <select id="mikrotik_site_id" name="mikrotik_site_id" class="pf-select select">
                            <option value="">— Seleccionar site (opcional) —</option>
                            @foreach($sites as $siteId => $siteNome)
                                <option value="{{ $siteId }}" {{ old('mikrotik_site_id') == $siteId ? 'selected' : '' }}>
                                    {{ $siteNome }}
                                </option>
                            @endforeach
                        </select>
                        @error('mikrotik_site_id') <div class="field-err">{{ $message }}</div> @enderror
                    </div>
                @else
                    <div class="site-note">
                        Nenhum site configurado.
                        <a href="{{ route('mikrotik.index') }}" target="_blank">Criar site em /mikrotik</a>
                    </div>
                @endif
            </div>

            <button type="submit" class="pf-submit">Cadastrar Cliente</button>
        </form>

    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var biTipo    = document.getElementById('bi_tipo');
    var biLabel   = document.getElementById('labelBiNumero');
    var outroWrap = document.getElementById('bi_tipo_outro_wrap');

    function updateTipo() {
        if (biTipo.value === 'Outro') {
            biLabel.textContent = 'Nº do documento *';
            outroWrap.style.display = 'block';
        } else {
            biLabel.textContent = biTipo.value + ' *';
            outroWrap.style.display = 'none';
        }
    }

    biTipo.addEventListener('change', updateTipo);
    updateTipo();
});
</script>
@endpush
@endsection
