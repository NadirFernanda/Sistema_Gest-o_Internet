@extends('layouts.app')

@section('page-title', 'Novo Modelo de Plano')

@section('content')
  @include('layouts.partials.clientes-hero', ['title' => 'Novo Modelo de Plano'])
  <div class="container">
    <form action="{{ route('plan-templates.store') }}" method="POST">
      @csrf
      <div>
        <label>Nome</label>
        <input type="text" name="name" required>
      </div>
      <div>
        <label>Descrição</label>
        <textarea name="description"></textarea>
      </div>
      <div>
        <label>Preço (Kz)</label>
        <input type="number" step="0.01" name="preco">
      </div>
      <div>
        <label>Ciclo (dias)</label>
        <input type="number" name="ciclo">
      </div>
      <div>
        <label>Estado</label>
        <input type="text" name="estado">
      </div>
      <div class="sg-form-actions">
        <button class="btn btn-primary" type="submit">Salvar Plano</button>
      <a href="{{ route('plan-templates.index') }}" class="btn btn-ghost">Cancelar</a>
      </div>
    </form>
  </div>
@endsection
