@extends('layouts.app')

@section('page-title', 'Relatório do Site')

@section('content')
<div class="sg-report-page">
    <div class="sg-report-heading">
        <div>
            <h1 >Relatório: {{ $site->nome }}</h1>
            <p >Dados exclusivos deste site · {{ now()->format('d/m/Y H:i') }}</p>
        </div>
        <div class="sg-report-heading__actions">
            <a href="{{ route('relatorios.site.pdf', $site) }}" class="btn btn-export">Descarregar PDF</a>
            <a href="{{ route('relatorios.site.excel', $site) }}" class="btn btn-export">Descarregar Excel</a>
            <a href="{{ route('relatorios.site.pagamentos', $site) }}" class="btn btn-ghost">Histórico de pagamentos</a>
            <a href="{{ route('mikrotik.index', ['site_id' => $site->id]) }}" class="btn btn-ghost">Gestão do site</a>
        </div>
    </div>
    @include('relatorios.site-content')
</div>
@endsection
