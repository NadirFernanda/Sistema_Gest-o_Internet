
@extends('layouts.app')

@section('page-title', 'Detalhes da Cobrança')

@section('content')
@include('layouts.partials.clientes-hero', ['title' => 'Detalhes da Cobrança'])
<div class="container sg-detail-page">
    <div class="card sg-detail-card">
        <div class="card-body">
            <h5 class="card-title">{{ $cobranca->descricao }}</h5>
            <p><strong>Cliente:</strong> {{ $cobranca->cliente_nome }}</p>
            <p><strong>Valor:</strong> Kz {{ $cobranca->valor_formatado }}</p>
            <p><strong>Vencimento:</strong> {{ $cobranca->data_vencimento_formatada }}</p>
            <p><strong>Pagamento:</strong> {{ $cobranca->data_pagamento_formatada }}</p>
            <p><strong>Status:</strong>
                @if($cobranca->status === 'pago')
                    <span class="badge bg-success">Pago</span>
                @elseif($cobranca->status === 'atrasado')
                    <span class="badge bg-danger">Atrasado</span>
                @else
                    <span class="badge bg-warning text-dark">Pendente</span>
                @endif
            </p>
        </div>
    </div>
    <div class="sg-detail-actions">
        <a href="{{ route('cobrancas.comprovante', $cobranca->id) }}" class="btn btn-primary" target="_blank">Gerar Comprovante PDF</a>
        <a href="{{ route('cobrancas.index') }}" class="btn btn-ghost">Voltar às cobranças</a>
    </div>

    {{-- Downloads adicionais (se existirem anexos) --}}
    @include('partials.downloads', ['files' => $cobranca->files ?? $cobranca->attachments ?? []])
</div>
@endsection
