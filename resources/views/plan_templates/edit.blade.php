@extends('layouts.app')

@section('page-title', 'Editar Modelo de Plano')

@section('content')
  @include('layouts.partials.clientes-hero', ['title' => 'Editar Modelo de Plano'])
  <div class="container">
    <form action="{{ route('plan-templates.update', $template) }}" method="POST">
      @csrf
      @method('PUT')
      <div>
        <label>Nome</label>
        <input type="text" name="name" value="{{ old('name', $template->name) }}" required>
      </div>
      <div>
        <label>Descrição</label>
        <textarea name="description">{{ old('description', $template->description) }}</textarea>
      </div>
      <div>
        <label>Preço (Kz)</label>
        <input type="number" step="0.01" name="preco" value="{{ old('preco', $template->preco) }}">
      </div>
      <div>
        <label>Ciclo (dias)</label>
        <input type="number" name="ciclo" value="{{ old('ciclo', $template->ciclo) }}">
      </div>
      <div>
        <label>Estado</label>
        <input type="text" name="estado" value="{{ old('estado', $template->estado) }}">
      </div>
      <div class="sg-form-actions">
        <button class="btn btn-primary" type="submit">Salvar</button>
      <a href="{{ route('plan-templates.index') }}" class="btn btn-ghost">Cancelar</a>
      </div>
    </form>
  </div>
@endsection
