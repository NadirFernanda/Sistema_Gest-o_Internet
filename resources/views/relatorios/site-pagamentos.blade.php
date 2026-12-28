@extends('layouts.app')

@section('page-title', 'Histórico de Pagamentos')

@section('content')
<div class="sg-report-page">
    <div class="sg-report-heading">
        <div>
            <h1 >Histórico de pagamentos: {{ $site->nome }}</h1>
            <p >Registos exclusivos deste site · {{ now()->format('d/m/Y H:i') }}</p>
        </div>
        <div class="sg-report-heading__actions">
            @can('cobrancas.export')
            <a href="{{ route('relatorios.site.pagamentos.pdf', $site) }}" class="btn btn-export">Descarregar PDF</a>
            <a href="{{ route('relatorios.site.pagamentos.excel', $site) }}" class="btn btn-export">Descarregar Excel</a>
            @endcan
            <a href="{{ route('relatorios.site', $site) }}" class="btn btn-ghost">Relatório do site</a>
        </div>
    </div>
    @include('relatorios.site-pagamentos-content')
</div>
@endsection
