@extends('layouts.app')

@section('page-title', 'Modelos de Plano')

@section('content')
  @include('layouts.partials.clientes-hero', ['title' => 'Modelos de Plano', 'subtitle' => 'Configure os modelos usados nos planos dos clientes.'])
  <div class="container">

    <div class="templates-toolbar" role="toolbar" aria-label="Ações de planos">
      @can('planos.create')
      @unless(auth()->user()->isSocio())
      <a href="{{ route('plan-templates.create') }}" class="btn btn-cta template-btn">Novo Plano</a>
      @endunless
      @endcan
      <button id="reloadTemplatesBtn" type="button" class="btn btn-ghost template-btn">Recarregar</button>
      <button id="closeTemplatesBtn" type="button" class="btn btn-ghost template-btn">Fechar</button>
    </div>

    <table class="table" style="width:100%; margin-top:8px; border-collapse:collapse;">
      <thead>
        <tr style="text-align:left">
          <th>Nome</th>
          <th>Preço</th>
          <th>Ciclo (dias)</th>
          <th>Clientes ativos</th>
          <th>Estado</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($templates as $t)
          <tr>
            <td>{{ $t->name }}</td>
            <td>{{ $t->preco ? 'Kz ' . number_format($t->preco, 2, ',', '.') : '-' }}</td>
            <td>{{ $t->ciclo ?? '-' }}</td>
            <td style="white-space:nowrap">{{ $t->active_clients_count ?? 0 }} {{ ($t->active_clients_count ?? 0) === 1 ? 'Cliente' : 'Clientes' }} cadastrados</td>
            <td>{{ $t->estado ?? '-' }}</td>
            <td style="text-align:right">
              @if($t->id)
                @unless(auth()->user()->isSocio())
                @can('planos.edit')
                <a href="{{ route('plan-templates.edit', $t) }}" class="btn-icon btn-warning" title="Editar" aria-label="Editar Plano">
                  <i class="bi bi-pencil" aria-hidden="true"></i>
                </a>
                @endcan
                @can('planos.delete')
                <form action="{{ route('plan-templates.destroy', $t) }}" method="POST" style="display:inline-block; margin-left:6px;" onsubmit="return confirm('Remover este plano?');">
                  @csrf
                  @method('DELETE')
                  <button class="btn-icon btn-danger" type="submit" title="Remover" aria-label="Remover Plano">
                    <i class="bi bi-trash" aria-hidden="true"></i>
                  </button>
                </form>
                @endcan
                @endunless
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5">Nenhum plano cadastrado.</td></tr>
        @endforelse
      </tbody>
    </table>

    @if($templates->hasPages())
      <div style="margin-top:16px;">
        {{ $templates->links() }}
      </div>
    @endif
  </div>

      <script>
        (function(){
          const reload = document.getElementById('reloadTemplatesBtn');
          const closeBtn = document.getElementById('closeTemplatesBtn');
          if(reload){
            reload.addEventListener('click', function(e){
              e.preventDefault();
              // simple full refresh; could be enhanced to re-fetch via AJAX
              window.location.reload();
            });
          }
          if(closeBtn){
            closeBtn.addEventListener('click', function(){
              // if modal wrapper exists, hide it; otherwise navigate back
              const modal = document.getElementById('templatesModal') || document.querySelector('.modal');
              if(modal) modal.style.display = 'none';
              else history.back();
            });
          }
        })();
      </script>
@endsection
