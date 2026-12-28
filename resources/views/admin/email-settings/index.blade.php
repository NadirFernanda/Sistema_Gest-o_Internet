@extends('layouts.app')

@section('content')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

<div class="estoque-container-moderna">
    @include('layouts.partials.clientes-hero', [
        'title'    => 'Configuração de Email',
        'subtitle' => 'Defina o servidor SMTP e teste o envio de emails do sistema.',
        'stackLeft' => true,
    ])

    <div class="sg-action-bar">
        <a href="{{ route('dashboard') }}" class="btn btn-ghost">← Painel</a>
    </div>

    @if (session('success'))
        <div class="pf-alert pf-alert--success">
            {{ session('success') }}
        </div>
    @endif

    <div class="email-settings-card">
        <form method="POST" action="{{ route('email-settings.update') }}">
            @csrf @method('PUT')

            <div class="email-settings-grid">

                <div class="email-settings-section">
                    <div class="email-settings-section__title">
                        Servidor SMTP
                    </div>
                </div>

                <div>
                    <label >Host (servidor)</label>
                    <input type="text" name="mail_host" value="{{ old('mail_host', $cfg['host']) }}"
                           placeholder="smtp.gmail.com" class="search-input"  required>
                    @error('mail_host') <div class="field-err">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label >Porta</label>
                    <input type="number" name="mail_port" value="{{ old('mail_port', $cfg['port']) }}"
                           placeholder="587" class="search-input"  required>
                    @error('mail_port') <div class="field-err">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label >Utilizador (email)</label>
                    <input type="text" name="mail_username" value="{{ old('mail_username', $cfg['username']) }}"
                           placeholder="noreply@angolawifi.ao" class="search-input" >
                    @error('mail_username') <div class="field-err">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label >Password <span class="email-settings-hint">(deixar vazio = manter)</span></label>
                    <input type="password" name="mail_password" autocomplete="new-password"
                           placeholder="••••••••" class="search-input" >
                    @error('mail_password') <div class="field-err">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label >Encriptação</label>
                    <select name="mail_encryption" class="search-input" >
                        <option value="tls"  {{ $cfg['encryption'] === 'tls'  ? 'selected' : '' }}>TLS (porta 587)</option>
                        <option value="ssl"  {{ $cfg['encryption'] === 'ssl'  ? 'selected' : '' }}>SSL (porta 465)</option>
                        <option value="none" {{ $cfg['encryption'] === 'none' ? 'selected' : '' }}>Nenhuma (porta 25)</option>
                    </select>
                </div>

                <div class="email-settings-section">
                    <div class="email-settings-section__title">
                        Remetente
                    </div>
                </div>

                <div>
                    <label >Nome do remetente</label>
                    <input type="text" name="mail_from_name" value="{{ old('mail_from_name', $cfg['from_name']) }}"
                           placeholder="AngolaWiFi" class="search-input"  required>
                    @error('mail_from_name') <div class="field-err">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label >Email do remetente</label>
                    <input type="email" name="mail_from_email" value="{{ old('mail_from_email', $cfg['from_email']) }}"
                           placeholder="noreply@angolawifi.ao" class="search-input"  required>
                    @error('mail_from_email') <div class="field-err">{{ $message }}</div> @enderror
                </div>

            </div>

            <div class="email-settings-actions">
                <button type="submit" class="btn btn-search">Guardar configurações</button>
            </div>
        </form>

        {{-- Testar envio --}}
        <div class="email-settings-test">
            <div class="email-settings-test__title">Testar envio</div>

            @if (session('teste_ok'))
                <div class="pf-alert pf-alert--success">
                    ✅ {{ session('teste_ok') }}
                </div>
            @endif
            @if (session('teste_erro'))
                <div class="pf-alert pf-alert--error">
                    ❌ {{ session('teste_erro') }}
                </div>
            @endif

            <form method="POST" action="{{ route('email-settings.testar') }}">
                @csrf
                <div class="email-settings-test__form">
                    <input type="email" name="email_teste" placeholder="email@destino.com"
                           value="{{ old('email_teste') }}"
                           class="search-input"  required>
                    <button type="submit" class="btn btn-search">
                        Enviar email de teste
                    </button>
                </div>
                @error('email_teste')
                    <div class="field-err">{{ $message }}</div>
                @enderror
            </form>
        </div>
    </div>
</div>
@endsection
