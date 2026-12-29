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
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </a>
                        @can('cobrancas.edit')
                            <a href="{{ route('cobrancas.edit', $cobranca->id) }}" class="btn-icon btn-warning" title="Editar" aria-label="Editar">
                                <!-- edit icon -->
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                            </a>
                        @endcan
                        <a href="{{ route('cobrancas.comprovante', $cobranca->id) }}" class="btn-icon btn-success" title="Comprovante PDF" target="_blank" aria-label="Comprovante PDF">
                            <!-- pdf icon -->
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                        </a>
                        @can('cobrancas.delete')
                            <form action="{{ route('cobrancas.destroy', $cobranca->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Tem certeza que deseja remover esta cobrança?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-icon btn-danger" title="Remover" aria-label="Remover">
                                    <!-- trash icon -->
                                    <i class="bi bi-trash" aria-hidden="true"></i>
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
