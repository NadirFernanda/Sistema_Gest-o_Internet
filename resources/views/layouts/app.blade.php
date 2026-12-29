<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', 'SGAW') — AngolaWiFi</title>

    <!-- Favicons -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    @if (!request()->is('login'))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ config('app.asset_version', '1') }}">
    @else
        <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ config('app.asset_version', '1') }}">
    @endif

    @stack('styles')
    @if (!request()->is('login'))
        <link rel="stylesheet" href="{{ asset('css/panel.css') }}?v={{ filemtime(public_path('css/panel.css')) }}">
    @endif
</head>
<body class="{{ $hideSidebar ?? false ? 'sg-no-sidebar' : '' }}">

@if (!request()->is('login'))
@auth
@php
    $sgRoles    = auth()->user()->getRoleNames();
    $sgRole     = session('acting_as_role') ?: ($sgRoles->isNotEmpty() ? $sgRoles->implode(', ') : '—');
    $sgNome     = auth()->user()->name ?? 'Admin';
    $sgInicial  = strtoupper(mb_substr($sgNome, 0, 1));
    $sgCurrent  = request()->routeIs('dashboard') ? 'dashboard' : '';
@endphp

<!-- ── Sidebar ── -->
<aside class="sg-sidebar">
    <a href="{{ route('dashboard') }}" class="sg-sb-logo">
        <img src="{{ asset('img/logo2.jpeg') }}" alt="Logo">
        <div>
            <div class="sb-name">AngolaWiFi</div>
            <div class="sb-tag">Conectarmos Angola</div>
        </div>
    </a>

    @php
        $userSites = \Illuminate\Support\Facades\DB::table('mikrotik_sites')
            ->whereIn('id', auth()->user()->availableSiteIds())
            ->orderBy('nome')->get(['id', 'nome']);
        $activeSiteId = auth()->user()->activeSiteId();
    @endphp
    @if($userSites->isNotEmpty())
        <form method="POST" action="{{ route('sites.select') }}" style="padding:12px 14px;">
            @csrf
            <label for="socio-site-select" style="display:block;color:#ddd;font-size:.75rem;margin-bottom:5px;">Site em gestão</label>
            <select id="socio-site-select" name="site_id" onchange="this.form.submit()" style="width:100%;padding:8px;border-radius:6px;">
                @foreach($userSites as $userSite)
                    <option value="{{ $userSite->id }}" @selected($activeSiteId === (int) $userSite->id)>{{ $userSite->nome }}</option>
                @endforeach
            </select>
        </form>
    @endif

    <nav class="sg-sb-nav">
        <a href="{{ route('dashboard') }}" class="sg-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-house" aria-hidden="true"></i>
            Painel Principal
        </a>
        <a href="{{ route('clientes') }}" class="sg-nav-item {{ request()->routeIs('clientes*') ? 'active' : '' }}">
            <i class="bi bi-people" aria-hidden="true"></i>
            Clientes
        </a>
        @if(auth()->user()->hasRole('Administrador'))
            <a href="{{ route('admin.clientes.sem-site') }}" class="sg-nav-item {{ request()->routeIs('admin.clientes.*') ? 'active' : '' }}">Clientes sem site</a>
        @endif
        @unless(auth()->user()->isSocio())
        <a href="{{ route('estoque_equipamentos.index') }}" class="sg-nav-item {{ request()->routeIs('estoque_equipamentos*') ? 'active' : '' }}">
            <i class="bi bi-boxes" aria-hidden="true"></i>
            Estoque
        </a>
        @endunless
        @php $mikrotikErros = \App\Models\MikroTikSite::where('api_status','erro')->count(); @endphp
        <a href="{{ route('mikrotik.index') }}" class="sg-nav-item {{ request()->routeIs('mikrotik*') ? 'active' : '' }}" style="position:relative;">
            <i class="bi bi-wifi" aria-hidden="true"></i>
            MikroTik
            @if($mikrotikErros > 0)
            <span style="margin-left:auto;background:#e74c3c;color:#fff;font-size:.65em;font-weight:800;border-radius:12px;padding:1px 7px;animation:sg-badge-blink 1.4s ease-in-out infinite;">{{ $mikrotikErros }}</span>
            @endif
        </a>
        @unless(auth()->user()->isSocio())
        <a href="{{ route('alertas') }}" class="sg-nav-item {{ request()->routeIs('alertas*') ? 'active' : '' }}">
            <i class="bi bi-bell" aria-hidden="true"></i>
            Alertas
        </a>
        @endunless
        @unless(auth()->user()->isSocio())
        <a href="{{ route('saldo-whatsapp.index') }}" class="sg-nav-item {{ request()->routeIs('saldo-whatsapp*') ? 'active' : '' }}">
            <i class="bi bi-whatsapp" aria-hidden="true"></i>
            WhatsApp
        </a>
        <a href="{{ route('whatsapp-comunicado.index') }}" class="sg-nav-item {{ request()->routeIs('whatsapp-comunicado*') ? 'active' : '' }}">
            <i class="bi bi-chat-left-text" aria-hidden="true"></i>
            Comunicados
        </a>
        @endunless
        <a href="{{ route('cobrancas.index') }}" class="sg-nav-item {{ request()->routeIs('cobrancas*') ? 'active' : '' }}">
            <i class="bi bi-bar-chart" aria-hidden="true"></i>
            Cobranças
        </a>
        @if($activeSiteId)
        <a href="{{ route('relatorios.site', $activeSiteId) }}" class="sg-nav-item {{ request()->routeIs('relatorios.site*') ? 'active' : '' }}">Relatório do Site</a>
        @endif
    </nav>

    <div class="sg-sb-foot">
        @unless(auth()->user()->isSocio())
        <a href="{{ route('email-settings.index') }}" class="sg-nav-item {{ request()->routeIs('email-settings*') ? 'active' : '' }}">
            <i class="bi bi-gear" aria-hidden="true"></i>
            Configurações
        </a>
        @endunless
        <div class="sg-brand-foot">AngolaWiFi</div>
        <div class="sg-brand-tag">Conectarmos Angola</div>
    </div>
</aside>

<!-- ── Main ── -->
<div class="sg-main">

    <!-- Topbar -->
    <header class="sg-topbar">
        <div class="sg-tb-left">
            @if (!request()->routeIs('dashboard'))
            <a href="{{ route('dashboard') }}">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                Painel
            </a>
            <span style="color:#ddd;">|</span>
            @endif
            <span class="sg-tb-title">@yield('page-title', 'Painel Principal')</span>
        </div>
        <div class="sg-tb-right">
            <div class="sg-avatar">{{ $sgInicial }}</div>
            <div>
                <div class="sg-uname">{{ $sgRole }}</div>
                <div class="sg-ustatus">Online</div>
            </div>
            <button class="sg-dd-btn" onclick="sgToggleMenu(event)">
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>
            <div class="sg-user-menu" id="sg-user-menu">
                <a href="{{ route('password.change') }}">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    Alterar senha
                </a>
                <hr>
                <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="sg-sair">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        Sair
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Page content -->
    <div class="sg-page-body">
        @yield('content')
    </div>

</div>

@endauth
@else
    {{-- Login page: sem sidebar --}}
    @yield('content')
@endif

@if (!request()->is('login'))
    <script src="{{ asset('js/main.js') }}"></script>
@endif

@stack('scripts')

@if (!request()->is('login'))
<script>
function sgToggleMenu(e) {
    e.stopPropagation();
    const m = document.getElementById('sg-user-menu');
    if (m) m.style.display = m.style.display === 'block' ? 'none' : 'block';
}
document.addEventListener('click', function() {
    const m = document.getElementById('sg-user-menu');
    if (m) m.style.display = 'none';
});
</script>
@endif

</body>
</html>
