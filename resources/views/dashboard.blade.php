<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGAW — Painel Principal</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        html,body{height:100%;overflow:hidden;}
        body{font-family:'Segoe UI',system-ui,-apple-system,sans-serif;background:#f0f2f5;height:100vh;display:flex;overflow:hidden;}

        /* ── Sidebar ── */
        .sidebar{width:230px;height:100vh;background:#1a1e3a;display:flex;flex-direction:column;position:fixed;left:0;top:0;bottom:0;z-index:100;overflow:hidden;}
        .sb-logo{padding:22px 20px 18px;border-bottom:1px solid rgba(255,255,255,.08);display:flex;align-items:center;gap:10px;}
        .sb-logo img{width:40px;height:40px;border-radius:8px;object-fit:cover;}
        .sb-logo-text .name{color:#F5A800;font-size:1.15em;font-weight:800;letter-spacing:-.3px;line-height:1.1;}
        .sb-logo-text .tag{color:rgba(255,255,255,.45);font-size:.7em;margin-top:2px;}
        .sb-nav{flex:1;padding:12px 0;}
        .nav-item{display:flex;align-items:center;gap:10px;padding:11px 20px;color:rgba(255,255,255,.6);text-decoration:none;font-size:.88em;transition:all .15s;border-right:3px solid transparent;}
        .nav-item:hover{background:rgba(255,255,255,.07);color:#fff;}
        .nav-item.active{background:rgba(245,168,0,.12);color:#F5A800;border-right-color:#F5A800;}
        .nav-item .bi{width:18px;min-width:18px;font-size:18px;line-height:1;}
        .sb-bottom{border-top:1px solid rgba(255,255,255,.08);padding:14px 0 10px;}
        .sb-bottom-brand{padding:8px 20px 4px;color:#F5A800;font-weight:700;font-size:.9em;}
        .sb-bottom-tag{padding:0 20px 10px;color:rgba(255,255,255,.35);font-size:.7em;}

        /* ── Main ── */
        .main{margin-left:230px;flex:1;display:flex;flex-direction:column;height:100vh;overflow:hidden;min-width:0;}

        /* ── Topbar ── */
        .topbar{background:#fff;padding:14px 28px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 1px 4px rgba(0,0,0,.06);gap:16px;}
        .tb-left h1{font-size:1.18em;font-weight:700;color:#1a1e3a;}
        .tb-left p{font-size:.78em;color:#999;margin-top:2px;}
        .tb-date{display:flex;align-items:center;gap:7px;background:#f7f8fb;border:1px solid #ebebf0;border-radius:9px;padding:7px 13px;font-size:.8em;color:#666;white-space:nowrap;}
        .tb-right{display:flex;align-items:center;gap:10px;position:relative;flex-shrink:0;}
        .avatar{width:36px;height:36px;background:#F5A800;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.95em;flex-shrink:0;}
        .user-info .uname{font-size:.86em;font-weight:600;color:#222;line-height:1.2;}
        .user-info .ustatus{font-size:.73em;color:#2ecc71;display:flex;align-items:center;gap:3px;}
        .ustatus::before{content:'●';font-size:.65em;}
        .dd-btn{background:none;border:none;cursor:pointer;color:#aaa;display:flex;align-items:center;padding:2px;}
        .user-menu{position:absolute;top:46px;right:0;background:#fff;border:1px solid #e0e0e0;border-radius:10px;box-shadow:0 4px 16px rgba(0,0,0,.1);min-width:160px;z-index:200;display:none;overflow:hidden;}
        .user-menu a,.user-menu button{display:flex;align-items:center;gap:8px;padding:10px 14px;font-size:.86em;color:#333;text-decoration:none;border:none;background:none;width:100%;text-align:left;cursor:pointer;transition:background .12s;}
        .user-menu a:hover,.user-menu button:hover{background:#f5f5f5;}
        .user-menu .sair{color:#e74c3c;}
        .user-menu hr{border:none;border-top:1px solid #f0f0f0;margin:2px 0;}

        /* ── Content — única área com scroll ── */
        .content{padding:22px 28px;flex:1;overflow-y:auto;min-height:0;}
        .grid2{display:grid;grid-template-columns:1fr 1fr;gap:20px;}

        /* ── Cards ── */
        .card{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.06);}
        .card-hdr{display:flex;align-items:center;justify-content:space-between;padding:13px 20px;font-size:.78em;font-weight:700;letter-spacing:.06em;text-transform:uppercase;}
        .card-hdr.orange{background:#F5A800;color:#fff;}
        .card-hdr.dark{background:#1a1e3a;color:#fff;}
        .menu-row{display:flex;align-items:center;gap:14px;padding:13px 20px;border-bottom:1px solid #f4f4f4;text-decoration:none;color:inherit;transition:background .12s;cursor:pointer;}
        .menu-row:last-child{border-bottom:none;}
        .menu-row:hover{background:#fafafa;}
        .mi{width:40px;height:40px;background:#F5A800;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
        .mi .bi{font-size:20px;line-height:1;color:#fff;}
        .mt{flex:1;}
        .mt-title{font-size:.9em;font-weight:600;color:#1a1e3a;}
        .mt-desc{font-size:.76em;color:#999;margin-top:2px;}
        .ma{color:#ccc;font-size:1.1em;line-height:1;}

        /* Submenu relatórios */
        .submenu{display:none;background:#fafafa;}
        .submenu .menu-row{padding-left:74px;border-bottom:1px solid #efefef;}

        footer{text-align:center;padding:14px;font-size:.75em;color:#bbb;}

        @media(max-width:900px){.grid2{grid-template-columns:1fr;}}
        @media(max-width:680px){.sidebar{display:none;}.main{margin-left:0;}.tb-date{display:none;}}

        /* ── Alerta de IP MikroTik ── */
        @keyframes sg-blink {
            0%,100%{opacity:1;box-shadow:0 0 0 0 rgba(220,53,69,.45);}
            50%{opacity:.92;box-shadow:0 0 0 8px rgba(220,53,69,0);}
        }
        .sg-ip-alert {
            margin:0 28px 18px;
            background:#fff0f0;
            border:1.5px solid #e74c3c;
            border-radius:12px;
            padding:14px 18px;
            display:flex;
            align-items:flex-start;
            gap:14px;
            animation:sg-blink 1.6s ease-in-out infinite;
            cursor:pointer;
        }
        .sg-ip-alert__icon {
            width:36px;height:36px;background:#e74c3c;border-radius:50%;
            display:flex;align-items:center;justify-content:center;
            flex-shrink:0;color:#fff;font-size:1.2rem;font-weight:800;
        }
        .sg-ip-alert__body {flex:1;min-width:0;}
        .sg-ip-alert__title {font-size:.95em;font-weight:700;color:#c0392b;margin-bottom:6px;}
        .sg-ip-alert__list {list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:4px;}
        .sg-ip-alert__item {font-size:.82em;color:#555;display:flex;align-items:baseline;gap:6px;}
        .sg-ip-alert__site {font-weight:700;color:#c0392b;white-space:nowrap;}
        .sg-ip-alert__err {color:#888;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:420px;}
        .sg-ip-alert__link {margin-left:auto;font-size:.82em;font-weight:700;color:#e74c3c;text-decoration:none;white-space:nowrap;padding:6px 14px;border:1.5px solid #e74c3c;border-radius:8px;flex-shrink:0;align-self:center;}
        .sg-ip-alert__link:hover{background:#e74c3c;color:#fff;}
    </style>
</head>
<body>

@auth
@php
    $roleNames  = auth()->user()->getRoleNames();
    $activeRole = session('acting_as_role') ?: ($roleNames->isNotEmpty() ? $roleNames->implode(', ') : '—');
    $lojaToken  = config('services.sg.admin_token');
    $lojaBase   = rtrim(config('services.sg.loja_url', env('LOJA_URL','http://127.0.0.1:8001')), '/');
    $lojaUrl    = $lojaToken ? $lojaBase.'/admin?sg_sso='.urlencode($lojaToken) : $lojaBase.'/admin';
    $meses      = ['','Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
    $semana     = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];
    $agora      = now();
    $dataFmt    = $agora->day.' de '.$meses[$agora->month].' de '.$agora->year;
    $diaSemana  = $semana[$agora->dayOfWeek];
    $hora       = $agora->format('H:i');
    $nome       = auth()->user()->name ?? 'Admin';
    $inicial    = strtoupper(mb_substr($nome, 0, 1));
@endphp

<!-- ── Sidebar ── -->
<aside class="sidebar">
    <div class="sb-logo">
        <img src="{{ asset('img/logo2.jpeg') }}" alt="Logo">
        <div class="sb-logo-text">
            <div class="name">AngolaWiFi</div>
            <div class="tag">Conectarmos Angola</div>
        </div>
    </div>
    <nav class="sb-nav">
        <a href="{{ route('dashboard') }}" class="nav-item active">
            <i class="bi bi-house" aria-hidden="true"></i>
            Painel Principal
        </a>
        <a href="{{ route('relatorios.gerais') }}" class="nav-item">
            <i class="bi bi-bar-chart" aria-hidden="true"></i>
            Relatórios Gerais
        </a>
    </nav>
    <div class="sb-bottom">
        <a href="#" class="nav-item">
            <i class="bi bi-question-circle" aria-hidden="true"></i>
            Suporte
        </a>
        <div class="sb-bottom-brand">AngolaWiFi</div>
        <div class="sb-bottom-tag">Conectarmos Angola</div>
    </div>
</aside>

<!-- ── Main ── -->
<div class="main">

    <!-- Topbar -->
    <header class="topbar">
        <div class="tb-left">
            <h1>Bem-vindo ao SGAW</h1>
            <p>Sistema de Gestão AngolaWiFi</p>
        </div>

        <div class="tb-date">
            <i class="bi bi-calendar" aria-hidden="true"></i>
            {{ $dataFmt }} &nbsp;·&nbsp; {{ $diaSemana }}, {{ $hora }}
        </div>

        <div class="tb-right">
            <div class="avatar">{{ $inicial }}</div>
            <div class="user-info">
                <div class="uname">{{ $activeRole }}</div>
                <div class="ustatus">Online</div>
            </div>
            <button class="dd-btn" onclick="toggleUserMenu(event)">
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>
            <div class="user-menu" id="user-menu">
                <a href="{{ route('password.change') }}">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    Alterar senha
                </a>
                <hr>
                <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="sair">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        Sair
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Alerta de sites MikroTik com erro de ligação -->
    @if(isset($sitesComErro) && $sitesComErro->count() > 0)
    <div class="sg-ip-alert" onclick="window.location='{{ route('mikrotik.index') }}'">
        <div class="sg-ip-alert__icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></div>
        <div class="sg-ip-alert__body">
            <div class="sg-ip-alert__title">
                {{ $sitesComErro->count() }} site(s) MikroTik com erro de ligação — IP incorreto ou inacessível
            </div>
            <ul class="sg-ip-alert__list">
                @foreach($sitesComErro->take(4) as $siteErro)
                <li class="sg-ip-alert__item">
                    <span class="sg-ip-alert__site">{{ $siteErro->nome }}</span>
                    <span style="color:#ccc;">·</span>
                    <span class="sg-ip-alert__err" title="{{ $siteErro->api_last_error }}">{{ Str::limit($siteErro->api_last_error, 80) }}</span>
                </li>
                @endforeach
                @if($sitesComErro->count() > 4)
                <li class="sg-ip-alert__item" style="color:#aaa;font-style:italic;">
                    + {{ $sitesComErro->count() - 4 }} mais…
                </li>
                @endif
            </ul>
        </div>
        <a href="{{ route('mikrotik.index') }}" class="sg-ip-alert__link" onclick="event.stopPropagation()">Ver sites</a>
    </div>
    @endif

    <!-- Grid -->
    <main class="content">
        <div class="grid2">

            <!-- OPERAÇÕES -->
            <div class="card">
                <div class="card-hdr orange">
                    <span>Operações</span>
                    <i class="bi bi-grid" aria-hidden="true"></i>
                </div>

                <a href="{{ route('clientes') }}" class="menu-row">
                    <div class="mi"><i class="bi bi-people" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Clientes</div><div class="mt-desc">Gerir clientes e serviços</div></div>
                    <span class="ma">›</span>
                </a>

                <a href="{{ $lojaUrl }}" class="menu-row" target="_blank" rel="noopener">
                    <div class="mi"><i class="bi bi-bag" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Loja</div><div class="mt-desc">Vendas de planos e produtos</div></div>
                    <span class="ma">›</span>
                </a>

                <a href="{{ route('estoque_equipamentos.index') }}" class="menu-row">
                    <div class="mi"><i class="bi bi-boxes" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Estoque de Equipamentos</div><div class="mt-desc">Gerir stock de equipamentos</div></div>
                    <span class="ma">›</span>
                </a>

                <a href="{{ route('mikrotik.index') }}" class="menu-row">
                    <div class="mi"><i class="bi bi-wifi" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">MikroTik</div><div class="mt-desc">Gestão de dispositivos MikroTik</div></div>
                    <span class="ma">›</span>
                </a>

                <a href="{{ route('whatsapp-comunicado.index') }}" class="menu-row">
                    <div class="mi"><i class="bi bi-chat-left-text" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Comunicados WhatsApp</div><div class="mt-desc">Enviar comunicados via WhatsApp</div></div>
                    <span class="ma">›</span>
                </a>

                <a href="{{ route('email-settings.index') }}" class="menu-row">
                    <div class="mi"><i class="bi bi-envelope" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Configurar Email</div><div class="mt-desc">Configurações de envio de e-mails</div></div>
                    <span class="ma">›</span>
                </a>
            </div>

            <!-- INFORMAÇÕES / GESTÃO -->
            <div class="card">
                <div class="card-hdr dark">
                    <span>Informações / Gestão</span>
                    <i class="bi bi-grid" aria-hidden="true"></i>
                </div>

                <a href="{{ app()->router->has('planos.index') ? route('planos.index') : url('/planos') }}" class="menu-row">
                    <div class="mi"><i class="bi bi-card-list" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Planos</div><div class="mt-desc">Gerir planos e pacotes</div></div>
                    <span class="ma">›</span>
                </a>

                <a href="{{ route('alertas') }}" class="menu-row">
                    <div class="mi"><i class="bi bi-bell" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Alertas</div><div class="mt-desc">Ver alertas e notificações</div></div>
                    <span class="ma">›</span>
                </a>

                <div class="menu-row" onclick="toggleRelatorios()">
                    <div class="mi"><i class="bi bi-bar-chart" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Relatórios</div><div class="mt-desc">Relatórios e estatísticas</div></div>
                    <span class="ma" id="rel-arrow">∨</span>
                </div>
                <div class="submenu" id="submenu-rel">
                    <a href="{{ route('cobrancas.index') }}" class="menu-row">
                        <div class="mt"><div class="mt-title">Cobrança</div></div><span class="ma">›</span>
                    </a>
                    <a href="{{ route('relatorios.gerais') }}" class="menu-row">
                        <div class="mt"><div class="mt-title">Geral</div></div><span class="ma">›</span>
                    </a>
                    @if(app()->router->has('admin.audit.index'))
                        <a href="{{ route('admin.audit.index') }}" class="menu-row">
                            <div class="mt"><div class="mt-title">Auditoria</div></div><span class="ma">›</span>
                        </a>
                    @else
                        <a href="{{ url('/admin/audit-logs') }}" class="menu-row">
                            <div class="mt"><div class="mt-title">Auditoria</div></div><span class="ma">›</span>
                        </a>
                    @endif
                </div>

                <a href="{{ route('saldo-whatsapp.index') }}" class="menu-row">
                    <div class="mi"><i class="bi bi-whatsapp" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Saldo WhatsApp</div><div class="mt-desc">Consultar saldo da conta WhatsApp</div></div>
                    <span class="ma">›</span>
                </a>

                <a href="http://mx100.angoweb.net/webmail" class="menu-row" target="_blank" rel="noopener">
                    <div class="mi"><i class="bi bi-envelope" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Webmail</div><div class="mt-desc">Aceder ao webmail da empresa</div></div>
                    <span class="ma">›</span>
                </a>

                @can('users.view')
                <a href="{{ route('admin.users.index') }}" class="menu-row">
                    <div class="mi"><i class="bi bi-people" aria-hidden="true"></i></div>
                    <div class="mt"><div class="mt-title">Usuários</div><div class="mt-desc">Gerir usuários do sistema</div></div>
                    <span class="ma">›</span>
                </a>
                @endcan
            </div>

        </div>
    </main>

    <footer>© {{ date('Y') }} AngolaWiFi — Todos os direitos reservados.</footer>
</div>

@endauth

<script>
function toggleUserMenu(e) {
    e.stopPropagation();
    const m = document.getElementById('user-menu');
    m.style.display = m.style.display === 'block' ? 'none' : 'block';
}
document.addEventListener('click', () => { document.getElementById('user-menu').style.display = 'none'; });

function toggleRelatorios() {
    const sub = document.getElementById('submenu-rel');
    const arr = document.getElementById('rel-arrow');
    const open = sub.style.display === 'block';
    sub.style.display = open ? 'none' : 'block';
    arr.textContent  = open ? '∨' : '∧';
}
</script>
</body>
</html>
