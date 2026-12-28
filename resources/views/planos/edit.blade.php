@extends('layouts.app')

@section('page-title', 'Editar Plano')

@section('content')
    <div class="estoque-container-moderna">
        @include('layouts.partials.clientes-hero', [
            'title' => 'Editar Plano',
            'subtitle' => $plano->nome,
            'heroCtAs' => '<a href="'.route('planos.index').'" class="btn btn-ghost">← Planos</a>',
        ])
        <div class="sg-form-layout">
        @include('planos._form', ['plano' => $plano, 'clientes' => $clientes, 'editMode' => true])
        </div>
    </div>
@endsection
