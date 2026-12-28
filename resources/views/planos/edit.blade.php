@extends('layouts.app')

@section('page-title', 'Editar Plano')

@section('content')
    <div style="max-width:900px;margin:18px auto;padding:18px;background:#fff;border-radius:10px;">
        <div style="margin-bottom:16px;text-align:center;">
            <a href="{{ route('planos.index') }}" class="btn btn-secondary" style="display:inline-block;width:auto;">← Voltar</a>
            <h2 style="margin-top:12px;">Editar Plano: {{ $plano->nome }}</h2>
        </div>
        @include('planos._form', ['plano' => $plano, 'clientes' => $clientes, 'editMode' => true])
    </div>
@endsection
