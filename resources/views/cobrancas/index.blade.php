@extends('layouts.app')

@section('content')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush


<div class="sg-report-list relatorio-cobrancas-card">
        @include('layouts.partials.clientes-hero', [
            'title' => 'Relatório de Cobranças',
            'subtitle' => '',
        ])



    <form method="GET" action="{{ route('cobrancas.index') }}" class="filtro-modern-cobranca filtro-moderna-extra">
        <div class="filtro-top" style="display:flex;align-items:center;width:100%;margin-bottom:12px;gap:12px;flex-wrap:nowrap;">
            <div class="filtro-top-actions" style="display:flex;gap:12px;align-items:center;">
                <button type="submit" id="filtrar-btn" class="btn btn-primary filtro-btn">Filtrar</button>
                <a href="{{ route('cobrancas.index') }}" class="btn btn-secondary filtro-btn">Limpar</a>
                @can('cobrancas.create')
                    <a href="{{ route('cobrancas.create') }}" class="btn btn-cta">Cobrança</a>
                @endcan
                <a href="{{ route('dashboard') }}" class="btn btn-ghost">Painel</a>
            </div>
        </div>

        <div class="filtro-group">
            <label for="cliente">Cliente</label>
            <input type="text" name="cliente" id="cliente" value="{{ request('cliente') }}" placeholder="Nome do cliente">
        </div>

        <div class="filtro-group">
            <label for="descricao">Descrição</label>
            <input type="text" name="descricao" id="descricao" value="{{ request('descricao') }}" placeholder="Descrição da cobrança">
        </div>

        <div class="filtro-group">
            <label for="status">Status</label>
            <select name="status" id="status" class="select" data-no-choices data-placeholder="Filtrar por status...">
                <option value="">Todos</option>
                <option value="pendente" {{ request('status') == 'pendente' ? 'selected' : '' }}>Pendente</option>
                <option value="pago" {{ request('status') == 'pago' ? 'selected' : '' }}>Pago</option>
                <option value="atrasado" {{ request('status') == 'atrasado' ? 'selected' : '' }}>Atrasado</option>
            </select>
        </div>

        <div class="filtro-group">
            <label for="valor">Valor</label>
            <input type="number" step="0.01" name="valor" id="valor" value="{{ request('valor') }}" placeholder="Valor exato">
        </div>

        <div class="filtro-group">
            <label for="data_vencimento">Data de Vencimento</label>
            <input type="date" name="data_vencimento" id="data_vencimento" value="{{ request('data_vencimento') }}" placeholder="yyyy-mm-dd">
        </div>

        <div class="filtro-group">
            <label for="data_pagamento">Data de Pagamento</label>
            <input type="date" name="data_pagamento" id="data_pagamento" value="{{ request('data_pagamento') }}" placeholder="yyyy-mm-dd">
        </div>

        <!-- ações de filtro agora ficam na toolbar acima (botão Filtrar submete o formulário via JS) -->
    </form>
    <div class="tabela-cobrancas-moderna">
    <table class="table table-bordered table-striped mt-4">
        <thead>
            <tr>
                <th>Nº</th>
                <th>Cliente</th>
                <th>Descrição</th>
                <th>Valor</th>
                <th>Vencimento</th>
                <th>Pagamento</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cobrancas as $cobranca)
                <tr>
                    <td>{{ $cobranca->id }}</td>
                    <td>{{ $cobranca->cliente_nome }}</td>
                    <td>{{ $cobranca->descricao }}</td>
                    <td>Kz {{ $cobranca->valor_formatado }}</td>
                    <td>{{ $cobranca->data_vencimento_formatada }}</td>
                    <td>{{ $cobranca->data_pagamento_formatada }}</td>
                    <td>
                        @if($cobranca->status === 'pago')
                            <span class="badge bg-success">Pago</span>
                        @elseif($cobranca->status === 'atrasado')
                            <span class="badge bg-danger">Atrasado</span>
                        @else
                            <span class="badge bg-warning text-dark">Pendente</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('cobrancas.show', $cobranca->id) }}" class="btn-icon btn-ghost" title="Ver Detalhes" aria-label="Ver Detalhes">
                            <!-- eye icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </a>
                        @can('cobrancas.edit')
                            <a href="{{ route('cobrancas.edit', $cobranca->id) }}" class="btn-icon btn-warning" title="Editar" aria-label="Editar">
                                <!-- edit icon -->
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                            </a>
                        @endcan
                        <a href="{{ route('cobrancas.comprovante', $cobranca->id) }}" class="btn-icon btn-success" title="Comprovante PDF" target="_blank" aria-label="Comprovante PDF">
                            <!-- pdf icon -->
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M10 13h4"/><path d="M10 17h4"/></svg>
                        </a>
                        @can('cobrancas.delete')
                            <form action="{{ route('cobrancas.destroy', $cobranca->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Tem certeza que deseja remover esta cobrança?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-icon btn-danger" title="Remover" aria-label="Remover">
                                    <!-- trash icon -->
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/></svg>
                                </button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="sg-data-table__empty">Nenhuma cobrança encontrada.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <div class="d-flex justify-content-center" style="margin-top:18px;">        
        {{ $cobrancas->links() }}
    </div>
    </div>

</div>
@endsection
