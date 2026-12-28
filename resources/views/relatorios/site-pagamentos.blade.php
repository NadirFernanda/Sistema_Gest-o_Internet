@extends('layouts.app')

@section('page-title', 'Histórico de Pagamentos')

@section('content')
<div class="sg-report-page" style="max-width:1150px;margin:22px auto;padding:0 18px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
        <div>
            <h1 style="margin:0;">Histórico de pagamentos: {{ $site->nome }}</h1>
            <p style="color:#666;margin:4px 0 0;">Registos exclusivos deste site · {{ now()->format('d/m/Y H:i') }}</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            @can('cobrancas.export')
            <a href="{{ route('relatorios.site.pagamentos.pdf', $site) }}" class="btn btn-ghost">Descarregar PDF</a>
            <a href="{{ route('relatorios.site.pagamentos.excel', $site) }}" class="btn btn-ghost">Descarregar Excel</a>
            @endcan
            <a href="{{ route('relatorios.site', $site) }}" class="btn btn-ghost">Relatório do site</a>
        </div>
    </div>
    @include('relatorios.site-pagamentos-content')
</div>
@endsection
