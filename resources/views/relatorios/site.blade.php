@extends('layouts.app')

@section('page-title', 'Relatório do Site')

@section('content')
<div class="sg-report-page" style="max-width:1150px;margin:22px auto;padding:0 18px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
        <div>
            <h1 style="margin:0;">Relatório: {{ $site->nome }}</h1>
            <p style="color:#666;margin:4px 0 0;">Dados exclusivos deste site · {{ now()->format('d/m/Y H:i') }}</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('relatorios.site.pdf', $site) }}" class="btn btn-ghost">Descarregar PDF</a>
            <a href="{{ route('relatorios.site.excel', $site) }}" class="btn btn-ghost">Descarregar Excel</a>
            <a href="{{ route('relatorios.site.pagamentos', $site) }}" class="btn btn-ghost">Histórico de pagamentos</a>
            <a href="{{ route('mikrotik.index', ['site_id' => $site->id]) }}" class="btn btn-ghost">Gestão do site</a>
        </div>
    </div>
    @include('relatorios.site-content')
</div>
@endsection
