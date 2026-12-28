@extends('layouts.app')

@section('page-title', 'Cadastrar Equipamento')

@section('content')
<style>
    .form-modern input[type="text"],
    .form-modern input[type="number"] {
        border-radius: 8px;
        border: 1px solid #ccc;
        padding: 10px 14px;
        font-size: 1rem;
        margin-bottom: 12px;
        width: 100%;
        box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        transition: border-color 0.2s, box-shadow 0.2s;
        outline: none;
    }
    .form-modern input[type="text"]:focus,
    .form-modern input[type="number"]:focus {
        border-color: #f7b500;
        box-shadow: 0 2px 8px rgba(247,181,0,0.10);
    }
    .form-modern label {
        font-size: 0.98rem;
        color: #222;
        margin-bottom: 2px;
        font-weight: 500;
    }
    .form-modern .form-group {
        margin-bottom: 18px;
        text-align: left;
    }
    .form-modern .btn-primary {
        background: #f7b500;
        color: #fff;
        border: none;
        border-radius: 10px;
        font-size: 1.2rem;
        padding: 12px 0;
        width: 100%;
        margin-top: 10px;
        box-shadow: 0 2px 8px rgba(247,181,0,0.08);
        transition: background 0.2s;
    }
    .form-modern .btn-primary:hover {
        background: #e0a800;
    }
</style>
<div class="container" style="max-width: 500px; margin: 40px auto;">
    {{-- botão-ícone 'Voltar' centralizado acima do formulário --}}
    <div style="text-align:center; max-width:500px; margin:0 auto 12px;">
        <a href="{{ route('estoque_equipamentos.index') }}" class="btn btn-ghost" title="Voltar" aria-label="Voltar" style="display:inline-block; margin:0 auto 12px;">Voltar</a>
    </div>
    <h2 style="text-align:center;">Cadastrar Equipamento no Estoque</h2>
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
