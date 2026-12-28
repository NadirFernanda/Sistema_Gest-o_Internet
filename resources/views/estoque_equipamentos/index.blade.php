@extends('layouts.app')

@section('page-title', 'Estoque de Equipamentos')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

@section('content')
<div class="clientes-container clients-page-container">
    <section class="clients-page" aria-labelledby="stock-page-title">
        <header class="clients-page__header">
            <div>
                <span class="clients-page__eyebrow">GESTÃO DE EQUIPAMENTOS</span>
                <h1 id="stock-page-title">Estoque de Equipamentos</h1>
                <p>Consulte os equipamentos disponíveis e acompanhe as quantidades.</p>
            </div>
            @can('estoque.edit')
                <a href="{{ route('estoque_equipamentos.create') }}" class="clients-page__primary">+ Cadastrar equipamento</a>
            @endcan
        </header>

        @if(session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="clients-page__panel">
            <div class="clients-page__toolbar">
                <form method="GET" action="{{ route('estoque_equipamentos.index') }}" class="clients-page__search" role="search">
                    <label for="stock-search" class="clients-page__label">Pesquisar equipamento</label>
                    <div class="clients-page__search-controls">
                        <input type="search" id="stock-search" name="busca" value="{{ request('busca') }}" placeholder="Nome, modelo ou nº de série">
                        <button type="submit">Pesquisar</button>
                    </div>
                </form>
            </div>

            <div class="clients-page__summary">
                <span>{{ $equipamentos->count() }} {{ $equipamentos->count() === 1 ? 'equipamento apresentado' : 'equipamentos apresentados' }}</span>
                @if(request()->filled('busca'))
                    <a href="{{ route('estoque_equipamentos.index') }}">Limpar pesquisa</a>
                @endif
            </div>

            <div class="sg-data-table" role="region" aria-label="Lista de equipamentos" tabindex="0">
                <table>
                    <thead><tr><th scope="col">Equipamento</th><th scope="col">Imagem</th><th scope="col">Descrição</th><th scope="col">Modelo</th><th scope="col">Nº de série</th><th scope="col">Quantidade</th><th scope="col">Ações</th></tr></thead>
                    <tbody>
                        @forelse($equipamentos as $equipamento)
                            @php $qty = (int) $equipamento->quantidade; @endphp
                            <tr>
                                <td><strong>{{ $equipamento->nome }}</strong></td>
                                <td>
                                    @if($equipamento->imagem)
                                        <img src="{{ asset('storage/' . $equipamento->imagem) }}" alt="Imagem de {{ $equipamento->nome }}" class="sg-data-table__thumb">
                                    @else
                                        <span class="sg-data-table__muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $equipamento->descricao ?: '—' }}</td>
                                <td>{{ $equipamento->modelo ?: '—' }}</td>
                                <td>{{ $equipamento->numero_serie ?: '—' }}</td>
                                <td>
                                    @if($qty <= 0)
                                        <span class="sg-stock-badge sg-stock-badge--empty">Indisponível</span>
                                    @else
                                        <span class="sg-stock-badge">{{ $qty }} em estoque</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="sg-data-table__actions">
                                        @can('estoque.edit')
                                            <a href="{{ route('estoque_equipamentos.edit', $equipamento->id) }}" class="btn-icon btn-warning" title="Editar" aria-label="Editar {{ $equipamento->nome }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                            </a>
                                        @endcan
                                        @can('estoque.delete')
                                            <form action="{{ route('estoque_equipamentos.destroy', $equipamento->id) }}" method="POST" onsubmit="return confirm('Deseja apagar este equipamento?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-icon btn-danger" title="Apagar" aria-label="Apagar {{ $equipamento->nome }}">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V8z"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/></svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="sg-data-table__empty">Nenhum equipamento encontrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($equipamentos, 'links'))
                <div class="sg-data-table__pagination">{{ $equipamentos->links() }}</div>
            @endif
        </div>
    </section>
</div>
@endsection
