@extends('layouts.app')

@section('page-title', 'Editar Equipamento')

@section('content')
@include('layouts.partials.clientes-hero', [
    'title' => 'Editar Equipamento',
    'heroCtAs' => '<a href="'.e(route('estoque_equipamentos.index')).'" class="btn btn-ghost">← Voltar ao estoque</a>',
])
<div class="container sg-legacy-form sg-wide-form">
    {{-- back button removed from header area --}}
    <form action="{{ route('estoque_equipamentos.update', $equipamento->id) }}" method="POST" class="form-modern" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="form-group">
            <label for="nome">Nome <span class="text-danger">*</span></label>
            <input type="text" id="nome" name="nome" value="{{ old('nome', $equipamento->nome) }}">
            @if ($errors->has('nome'))
                <div class="text-danger small">{{ $errors->first('nome') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="descricao">Descrição <span class="text-danger">*</span></label>
            <input type="text" id="descricao" name="descricao" value="{{ old('descricao', $equipamento->descricao) }}">
            @if ($errors->has('descricao'))
                <div class="text-danger small">{{ $errors->first('descricao') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="modelo">Modelo <span class="text-danger">*</span></label>
            <input type="text" id="modelo" name="modelo" value="{{ old('modelo', $equipamento->modelo) }}">
            @if ($errors->has('modelo'))
                <div class="text-danger small">{{ $errors->first('modelo') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="numero_serie">Número de Série <span class="text-danger">*</span></label>
            <input type="text" id="numero_serie" name="numero_serie" value="{{ old('numero_serie', $equipamento->numero_serie) }}">
            @if ($errors->has('numero_serie'))
                <div class="text-danger small">{{ $errors->first('numero_serie') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="quantidade">Quantidade <span class="text-danger">*</span></label>
            <input type="number" id="quantidade" name="quantidade" min="0" value="{{ old('quantidade', $equipamento->quantidade) }}">
            @if ($errors->has('quantidade'))
                <div class="text-danger small">{{ $errors->first('quantidade') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="preco">Preço de Venda (Kz)</label>
            <input type="number" id="preco" name="preco" min="0" placeholder="Deixe em branco para 'Consultar preço'" value="{{ old('preco', $equipamento->preco) }}">
            @if ($errors->has('preco'))
                <div class="text-danger small">{{ $errors->first('preco') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="imagem">Imagem (opcional)</label>
            @if($equipamento->imagem)
                <div style="margin-bottom:8px;">
                    <img src="{{ asset('storage/' . $equipamento->imagem) }}" alt="Imagem do equipamento" style="max-width:120px;max-height:90px;border-radius:6px;display:block;" />
                </div>
            @endif
            <input type="file" id="imagem" name="imagem" accept="image/*">
            @if ($errors->has('imagem'))
                <div class="text-danger small">{{ $errors->first('imagem') }}</div>
            @endif
        </div>
        <button type="submit" class="btn btn-primary">Salvar alterações</button>
    </form>
</div>
@endsection
