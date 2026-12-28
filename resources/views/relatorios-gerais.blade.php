@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

@section('content')

<div class="sg-report-list">
    @include('layouts.partials.clientes-hero', [
        'title' => 'Relatórios Gerais',
        'subtitle' => '',
        'stackLeft' => true,
    ])

    @if(session('status'))
        <div style="margin:12px 0;padding:12px 18px;background:#d4edda;border:1px solid #c3e6cb;border-radius:8px;color:#155724;">
            {{ session('status') }}
        </div>
    @endif
    @if(session('error'))
        <div style="margin:12px 0;padding:12px 18px;background:#f8d7da;border:1px solid #f5c6cb;border-radius:8px;color:#721c24;white-space:pre-wrap;word-break:break-all;">
            {{ session('error') }}
        </div>
    @endif

    <div class="sg-action-bar">
        <form method="GET" action="{{ route('relatorios.gerais') }}" class="search-form-inline">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Pesquisar por nome do arquivo..." class="search-input" />
            <button type="submit" class="btn btn-search">Pesquisar</button>
            @if(request('q'))
                <a href="{{ route('relatorios.gerais') }}" class="btn btn-ghost">Limpar</a>
            @endif
        </form>
        <div style="display:flex;gap:8px;">
            @include('relatorios.buttons')
            <a href="{{ route('dashboard') }}" class="btn btn-ghost">Painel</a>
        </div>
    </div>

    <div class="sg-data-table">
        <table>
            <thead>
                    <tr>
                        <th>Período</th>
                        <th>Arquivo</th>
                        <th>Data</th>
                        <th>Download</th>
                    </tr>
            </thead>
            <tbody>
                @forelse($historico ?? [] as $item)
                    <tr>
                        <td>{{ ucfirst($item['period']) }}</td>
                        <td style="word-break:break-all;">{{ $item['name'] }}</td>
                        <td>{{ $item['date'] }}</td>
                        <td>
                            <a href="{{ $item['url'] }}" class="btn-icon" title="Baixar" aria-label="Baixar">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="sg-data-table__empty">Nenhum relatório disponível.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="sg-data-table__pagination">
        {{ $paginacao ?? '' }}
    </div>

</div>

@endsection
