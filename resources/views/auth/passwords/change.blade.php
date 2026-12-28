@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/clientes.css') }}?v={{ filemtime(public_path('css/clientes.css')) }}">
@endpush

@section('content')
  @include('layouts.partials.clientes-hero', [
    'title' => 'Alterar senha',
    'subtitle' => '',
    'heroCtAs' => '<a href="'.e(url()->previous()).'" class="btn btn-ghost">← Voltar</a>',
  ])

<div class="change-password-wrapper">
  <div class="change-card">

    @if(session('status'))
      <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="change-form">
      @csrf

      <label class="form-label">Senha atual</label>
      <input type="password" name="current_password" class="form-control" required>
      @error('current_password')<div class="text-danger">{{ $message }}</div>@enderror

      <label class="form-label">Nova senha</label>
      <input type="password" name="password" class="form-control" required>
      @error('password')<div class="text-danger">{{ $message }}</div>@enderror

      <label class="form-label">Confirme nova senha</label>
      <input type="password" name="password_confirmation" class="form-control" required>

      <div class="form-actions">
        <button class="btn" type="submit">Alterar senha</button>
      </div>
    </form>
  </div>
</div>

@endsection
