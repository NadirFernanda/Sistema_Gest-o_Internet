@extends('layouts.app')

@section('page-title', 'Modelos de Plano')

@section('content')
  @include('layouts.partials.clientes-hero', ['title' => 'Modelos de Plano', 'subtitle' => 'Configure os modelos usados nos planos dos clientes.'])
  <div class="container templates-page">

    <div class="templates-toolbar" role="toolbar" aria-label="Ações de planos">
      @can('planos.create')
      @unless(auth()->user()->isSocio())
      <a href="{{ route('plan-templates.create') }}" class="btn btn-cta template-btn"><i class="bi bi-plus-lg" aria-hidden="true"></i> Novo modelo</a>
      @endunless
      @endcan
      <button id="reloadTemplatesBtn" type="button" class="btn btn-ghost template-btn"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Recarregar</button>
      <a href="{{ route('planos.index') }}" class="btn btn-ghost template-btn">Voltar aos planos</a>
    </div>

    <div class="templates-page__table">
    <table class="table">
      <thead>
        <tr>
          <th>Nome</th>
          <th>Preço</th>
          <th>Ciclo (dias)</th>
          <th>Clientes ativos</th>
          <th>Estado</th>
          <th>Acções</th>
        </tr>
      </thead>
      <tbody>
        @forelse($templates as $t)
          <tr>
            <td data-label="Nome">{{ $t->name }}</td>
            <td data-label="Preço">{{ $t->preco ? 'Kz ' . number_format($t->preco, 2, ',', '.') : '—' }}</td>
            <td data-label="Ciclo">{{ $t->ciclo ?? '—' }}</td>
            <td data-label="Clientes ativos">{{ $t->active_clients_count ?? 0 }} {{ ($t->active_clients_count ?? 0) === 1 ? 'cliente' : 'clientes' }}</td>
            <td data-label="Estado"><span class="templates-state {{ match($t->estado ?? '') { 'Ativo' => 'templates-state--active', 'Em aviso' => 'templates-state--warning', 'Suspenso' => 'templates-state--suspended', 'Cancelado' => 'templates-state--cancelled', default => '' } }}">{{ $t->estado ?? '—' }}</span></td>
            <td data-label="Acções">
              <div class="template-actions">
              @if($t->id)
                @unless(auth()->user()->isSocio())
                @can('planos.edit')
                <a href="{{ route('plan-templates.edit', $t) }}" class="btn-icon btn-warning" title="Editar" aria-label="Editar Plano">
                  <i class="bi bi-pencil" aria-hidden="true"></i>
                </a>
                @endcan
                @can('planos.delete')
                <form action="{{ route('plan-templates.destroy', $t) }}" method="POST" onsubmit="return confirm('Remover este plano?');">
                  @csrf
                  @method('DELETE')
                  <button class="btn-icon btn-danger" type="submit" title="Remover" aria-label="Remover Plano">
                    <i class="bi bi-trash" aria-hidden="true"></i>
                  </button>
                </form>
                @endcan
                @endunless
              @endif
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6">Nenhum modelo cadastrado.</td></tr>
        @endforelse
      </tbody>
    </table>
    </div>

    @if($templates->hasPages())
      <div style="margin-top:16px;">
        {{ $templates->links() }}
      </div>
    @endif
  </div>

      <script>
        (function(){
          const reload = document.getElementById('reloadTemplatesBtn');
          if(reload){
            reload.addEventListener('click', function(e){
              e.preventDefault();
              window.location.reload();
            });
          }
        })();
      </script>
@endsection
