@extends('layouts.app')

@section('page-title', 'Cadastrar Equipamento')

@section('content')
@include('layouts.partials.clientes-hero', [
    'title' => 'Cadastrar Equipamento no Estoque',
    'heroCtAs' => '<a href="'.e(route('estoque_equipamentos.index')).'" class="btn btn-ghost">← Voltar ao estoque</a>',
])
<div class="container sg-legacy-form sg-wide-form">
    <form action="{{ route('estoque_equipamentos.store') }}" method="POST" class="form-modern" enctype="multipart/form-data">
        @csrf
        <div class="form-group">
            <label for="nome">Nome <span class="text-danger">*</span></label>
            <input type="text" id="nome" name="nome" value="{{ old('nome') }}">
            @if ($errors->has('nome'))
                <div class="text-danger small">{{ $errors->first('nome') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="descricao">Descrição <span class="text-danger">*</span></label>
            <input type="text" id="descricao" name="descricao" value="{{ old('descricao') }}">
            @if ($errors->has('descricao'))
                <div class="text-danger small">{{ $errors->first('descricao') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="modelo">Modelo <span class="text-danger">*</span></label>
            <input type="text" id="modelo" name="modelo" value="{{ old('modelo') }}">
            @if ($errors->has('modelo'))
                <div class="text-danger small">{{ $errors->first('modelo') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="numero_serie">Número de Série <span class="text-danger">*</span></label>
            <input type="text" id="numero_serie" name="numero_serie" value="{{ old('numero_serie') }}">
            @if ($errors->has('numero_serie'))
                <div class="text-danger small">{{ $errors->first('numero_serie') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="quantidade">Quantidade <span class="text-danger">*</span></label>
            <input type="number" id="quantidade" name="quantidade" min="0" value="{{ old('quantidade', 1) }}">
            @if ($errors->has('quantidade'))
                <div class="text-danger small">{{ $errors->first('quantidade') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="preco">Preço de Venda (Kz)</label>
            <input type="number" id="preco" name="preco" min="0" placeholder="Deixe em branco para 'Consultar preço'" value="{{ old('preco') }}">
            @if ($errors->has('preco'))
                <div class="text-danger small">{{ $errors->first('preco') }}</div>
            @endif
        </div>
        <div class="form-group">
            <label for="imagem">Imagem (opcional)</label>
            <input type="file" id="imagem" name="imagem" accept="image/*">
            @if ($errors->has('imagem'))
                <div class="text-danger small">{{ $errors->first('imagem') }}</div>
            @endif
        </div>
        <button type="submit" class="btn btn-primary">Cadastrar</button>
    </form>
</div>
@endsection
