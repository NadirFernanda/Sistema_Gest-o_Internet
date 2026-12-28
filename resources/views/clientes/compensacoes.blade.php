@extends('layouts.app')

@section('content')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

<div class="clientes-container">
    @include('layouts.partials.clientes-hero', [
        'title' => 'Histórico de Compensações',
        'subtitle' => 'Lista, pesquisa e exportação de compensações do cliente',
        'stackLeft' => false,
    ])
    <!-- Toolbar styles centralized in resources/css/clientes.css -->

    <div class="clientes-toolbar" style="max-width:1100px;margin:18px auto;display:flex;gap:10px;align-items:center;">
        <form method="GET" action="{{ route('clientes.compensacoes', $cliente->id) }}" class="search-form-inline">
            <input type="search" name="busca" value="{{ request('busca') }}" placeholder="Pesquisar por plano, usuário ou data..." class="search-input" />
            <button type="submit" class="btn btn-search">Pesquisar</button>
            @if(request('busca'))
                <a href="{{ route('clientes.compensacoes', $cliente->id) }}" class="btn btn-ghost" style="margin-left:6px;">Limpar</a>
            @endif
        </form>
        <div style="display:flex;gap:8px;">
            @if(Route::has('clientes.compensacoes.export'))
                
            @endif
            <a href="{{ route('dashboard') }}" class="btn btn-ghost">Painel</a>
        </div>
    </div>

    @if($compensacoes->isEmpty())
        <div class="alert alert-info">Nenhuma compensação encontrada para este cliente.</div>
    @else
        <div class="estoque-tabela-moderna">
            <table class="tabela-estoque-moderna" style="width:100%;border-collapse:separate;">
                <thead>
                    <tr>
                        <th style="text-align:center;vertical-align:middle;width:6%;">ID</th>
                        <th style="text-align:center;vertical-align:middle;width:32%;">Plano</th>
                        <th style="text-align:center;vertical-align:middle;width:8%;">Dias</th>
                        <th style="text-align:center;vertical-align:middle;width:18%;">Anterior</th>
                        <th style="text-align:center;vertical-align:middle;width:18%;">Novo</th>
                        <th style="text-align:center;vertical-align:middle;width:10%;">Usuário</th>
                        <th style="text-align:center;vertical-align:middle;width:8%;">Data</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($compensacoes as $c)
                        @php
                            // Try both string and int keys (DB may return plano_id as string)
                            $planoObj = $planoMap->get((string)$c->plano_id) ?? $planoMap->get((int)$c->plano_id);
                            $planoNome = trim(optional($planoObj)->nome ?? '');
                            if (!$planoNome) {
                                $planoNome = 'Plano #' . $c->plano_id;
                            }

                            // Prepare user display: prefer role name (e.g. Admin) followed by real name
                            $userObj = $users->get($c->user_id);
                            $userName = null;
                            $roleName = null;
                            if ($userObj) {
                                // Eloquent User with roles
                                if (isset($userObj->name)) {
                                    $userName = $userObj->name;
                                }
                                if (isset($userObj->roles) && is_iterable($userObj->roles)) {
                                    // roles is a Collection when loaded via Eloquent
                                    try {
                                        $roleName = $userObj->roles->pluck('name')->first();
                                    } catch (\Exception $e) {
                                        // fallback for unexpected structure
                                        $roleName = null;
                                    }
                                }
                                // If roles not available, check common fallback fields
                                if (!$roleName && isset($userObj->role)) {
                                    $roleName = $userObj->role;
                                }
                            }
                            if (!$userName) {
                                $userName = $c->user_id ? 'Usuário #' . $c->user_id : '-';
                            }
                            $displayUser = $userName;
                            if ($roleName) {
                                $displayUser = ucfirst($roleName) . ': ' . $userName;
                            }
                        @endphp
                        <tr>
                            <td style="text-align:center;vertical-align:middle;">{{ $c->id }}</td>
                            <td style="text-align:center;vertical-align:middle;">{{ $planoNome }}</td>
                            <td style="text-align:center;vertical-align:middle;">{{ $c->dias_compensados }}</td>
                            <td style="text-align:center;vertical-align:middle;">{{ $c->anterior }}</td>
                            <td style="text-align:center;vertical-align:middle;">{{ $c->novo }}</td>
                            <td style="text-align:center;vertical-align:middle;">{{ $displayUser }}</td>
                            <td style="text-align:center;vertical-align:middle;">{{ \Carbon\Carbon::parse($c->created_at)->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

