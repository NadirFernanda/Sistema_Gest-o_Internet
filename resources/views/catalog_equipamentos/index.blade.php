@extends('layouts.app')

@section('content')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

<div class="estoque-container-moderna">
    @include('layouts.partials.clientes-hero', [
        'title' => 'Catálogo de Venda — Equipamentos',
        'subtitle' => 'Produtos visíveis na loja (angolawifi.ao/equipamentos)',
        'stackLeft' => true,
    ])

    <div class="clientes-toolbar">
        <form method="GET" action="{{ route('catalog_equipamentos.index') }}" class="search-form-inline">
            <input type="search" name="busca" value="{{ $busca ?? '' }}" placeholder="Pesquisar por nome ou categoria..." class="search-input" />
            <button type="submit" class="btn btn-search">Pesquisar</button>
            @if(!empty($busca))
                <a href="{{ route('catalog_equipamentos.index') }}" class="btn btn-ghost">Limpar</a>
            @endif
        </form>
        @can('catalogo.edit')
            <a href="{{ route('catalog_equipamentos.create') }}" class="btn btn-cta">+ Adicionar Produto</a>
        @endcan
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="estoque-tabela-moderna">
        <table class="tabela-estoque-moderna" style="width:100%;border-collapse:separate;">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Categoria</th>
                    <th>Preço (Kz)</th>
                    <th>Qtd.</th>
                    <th>Ativo</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($itens as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->nome }}</strong>
                            @if($item->descricao)
                                <br><small style="color:#64748b;">{{ Str::limit($item->descricao, 60) }}</small>
                            @endif
                        </td>
                        <td>{{ $item->categoria ?: '—' }}</td>
                        <td>{{ number_format($item->preco, 0, ',', '.') }}</td>
                        <td>
                            @if($item->quantidade <= 0)
                                <span style="color:#b91c1c;font-weight:700;">0 (sem stock)</span>
                            @else
                                {{ $item->quantidade }}
                            @endif
                        </td>
                        <td>
                            @if($item->ativo)
                                <span style="color:#16a34a;font-weight:700;"><i class="bi bi-check-lg" aria-hidden="true"></i> Visível</span>
                            @else
                                <span style="color:#94a3b8;">Oculto</span>
                            @endif
                        </td>
                        <td style="white-space:nowrap;">
                            @can('catalogo.edit')
                            <a href="{{ route('catalog_equipamentos.edit', $item->id) }}" class="btn-icon btn-warning" title="Editar">
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                            </a>
                            @endcan
                            @can('catalogo.delete')
                            <form action="{{ route('catalog_equipamentos.destroy', $item->id) }}" method="POST" style="display:inline-block;margin-left:6px;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-icon btn-danger" title="Apagar" onclick="return confirm('Remover este produto do catálogo?')">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:2rem;color:#64748b;">
                            Nenhum produto no catálogo.
                            @can('catalogo.edit')<a href="{{ route('catalog_equipamentos.create') }}">Adicionar o primeiro</a>@endcan
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($itens->hasPages())
        <div style="margin-top:16px;">
            {{ $itens->links() }}
        </div>
    @endif
</div>
@endsection
