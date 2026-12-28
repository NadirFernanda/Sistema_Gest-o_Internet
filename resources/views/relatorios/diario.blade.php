@extends('layouts.app')

@section('page-title', 'Relatório Diário')

@section('content')
<div class="sg-report-list">
    @include('layouts.partials.clientes-hero', ['title' => 'Relatório Diário'])
    <div class="sg-action-bar">
        <form class="search-form-inline" method="GET" action="{{ route('relatorios.diario') }}">
            <input type="search" name="q" id="buscaRelatoriosDiario" class="search-input" placeholder="Pesquise por nome do arquivo..." aria-label="Pesquisar relatórios" value="{{ request('q') }}">
            <button type="submit" class="btn btn-search">Pesquisar</button>
        </form>
        <a href="{{ route('dashboard') }}" class="btn btn-ghost">Painel</a>
    </div>

    <div class="sg-data-table">
    <table>
        <thead>
            <tr>
                <th>Período</th>
                <th>Arquivo</th>
                <th>Data</th>
                <th style="width:120px;text-align:center;">Download</th>
            </tr>
        </thead>
        <tbody>
            @forelse($historico ?? [] as $item)
                <tr>
                    <td>{{ ucfirst($item['period'] ?? 'diário') }}</td>
                    <td style="word-break:break-all;">{{ $item['name'] }}</td>
                    <td>{{ $item['date'] ?? '' }}</td>
                    <td class="text-center">
                        <a href="{{ $item['url'] ?? '#' }}" class="btn-icon" title="Baixar" aria-label="Baixar">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">Nenhum relatório disponível.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <div class="sg-data-table__pagination">
        {{ $paginacao ?? '' }}
    </div>

</div>
@endsection
