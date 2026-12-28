@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">

@endpush

@section('content')
<div class="estoque-container-moderna">

    @include('layouts.partials.clientes-hero', [
        'title'    => 'Editar Cliente',
        'subtitle' => 'Actualizar dados do assinante',
        'heroCtAs' => '<a href="'.route('clientes.show', $cliente->id).'" class="btn btn-ghost">← Ficha do cliente</a>',
    ])

    <div class="sg-form-layout">

        {{-- Client context chip --}}
        <div class="client-chip">
            <div class="client-chip__avatar">{{ mb_strtoupper(mb_substr($cliente->nome, 0, 1)) }}</div>
            <div>
                <div class="client-chip__name">{{ $cliente->nome }}</div>
                <div class="client-chip__bi">{{ $cliente->bi ?? 'Sem documento' }}</div>
            </div>
        </div>

        @if(session('error'))
            <div class="pf-alert pf-alert--error">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="pf-alert pf-alert--warn">
                <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('clientes.update', $cliente->id) }}">
            @csrf
            @method('PUT')

            {{-- ── Card 1: Identificação ── --}}
            <div class="pf-card">
                <div class="pf-card__header">
                    <div class="pf-card__step">1</div>
                    <div class="pf-card__title">Identificação</div>
                </div>

                <div class="pf-field">
                    <label class="pf-label" for="editNome">Nome completo <span style="color:#e05a4f">*</span></label>
                    <input id="editNome" name="nome" type="text"
                           value="{{ old('nome', $cliente->nome) }}"
                           placeholder="Nome completo do cliente"
                           class="pf-input" required>
                    @error('nome') <div class="field-err">{{ $message }}</div> @enderror
                </div>

                <div class="pf-field">
                    <label class="pf-label" for="editBI">BI / NIF <span style="color:#e05a4f">*</span></label>
                    <input id="editBI" name="bi" type="text"
                           value="{{ old('bi', $cliente->bi) }}"
                           placeholder="Número do documento"
                           class="pf-input" required>
                    @error('bi') <div class="field-err">{{ $message }}</div> @enderror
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
                        <label class="pf-label" for="editContato">Contacto (WhatsApp) <span style="color:#e05a4f">*</span></label>
                        <input id="editContato" name="contato" type="text"
                               value="{{ old('contato', $cliente->contato) }}"
                               placeholder="+244 9XX XXX XXX"
                               class="pf-input">
                        <div class="field-hint">Usado como username MikroTik</div>
                        @error('contato') <div class="field-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="pf-field">
                        <label class="pf-label" for="editEmail">Email</label>
                        <input id="editEmail" name="email" type="email"
                               value="{{ old('email', $cliente->email) }}"
                               placeholder="email@exemplo.com"
                               class="pf-input">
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
                        <label class="pf-label" for="editSite">Site atribuído</label>
                        <select id="editSite" name="mikrotik_site_id" class="pf-select select">
                            <option value="">— Sem site atribuído —</option>
                            @foreach($sites as $siteId => $siteNome)
                                <option value="{{ $siteId }}" {{ old('mikrotik_site_id', $cliente->mikrotik_site_id) == $siteId ? 'selected' : '' }}>
                                    {{ $siteNome }}
                                </option>
                            @endforeach
                        </select>
                        @error('mikrotik_site_id') <div class="field-err">{{ $message }}</div> @enderror
                    </div>
                @else
                    <div class="site-note">
                        Nenhum site MikroTik configurado.
                        <a href="{{ route('mikrotik.index') }}" target="_blank">Criar site em /mikrotik</a>
                    </div>
                @endif
            </div>

            <button type="submit" class="pf-submit">Guardar alterações</button>
        </form>

    </div>
</div>
@endsection
