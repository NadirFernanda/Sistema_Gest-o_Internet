@extends('layouts.app')

@section('page-title', 'Relatório de Equipamentos')

@section('content')
<div class="sg-report-list">
    @include('layouts.partials.clientes-hero', ['title' => 'Relatório de Equipamentos em Estoque'])
    <div class="sg-action-bar">
        <form class="search-form-inline" method="GET" action="{{ route('equipamentos.relatorio') }}">
            <input type="search" name="nome" id="buscaPlanos" class="search-input" placeholder="Pesquise por equipamento..." aria-label="Pesquisar equipamentos" value="{{ request('nome') }}">
            <button type="submit" class="btn btn-search">Pesquisar</button>
        </form>
        <a href="{{ route('dashboard') }}" class="btn btn-ghost">Painel</a>
    </div>
    <div class="sg-data-table">
    <table>
        <thead>
            <tr>
                <th>Nº</th>
                <th>Nome</th>
                <th>Descrição</th>
                <th>Modelo</th>
                <th>Nº Série</th>
                <th>Morada</th>
                <th>Ponto de Referência</th>
                <th>Quantidade em Estoque</th>
            </tr>
        </thead>
        <tbody>
            @forelse($equipamentos as $equipamento)
                <tr>
                    <td>{{ $equipamento->id }}</td>
                    <td>{{ $equipamento->nome }}</td>
                    <td>{{ $equipamento->descricao ?? '-' }}</td>
                    <td>{{ $equipamento->modelo ?? '-' }}</td>
                    <td>{{ $equipamento->numero_serie ?? '-' }}</td>
                    <td>{{ $equipamento->morada ?? '-' }}</td>
                    <td>{{ $equipamento->ponto_referencia ?? '-' }}</td>
                    <td>{{ $equipamento->quantidade ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="sg-data-table__empty">Nenhum equipamento encontrado.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>
    <div class="sg-data-table__pagination">
        {{ $equipamentos->links() }}
    </div>
</div>
@endsection
