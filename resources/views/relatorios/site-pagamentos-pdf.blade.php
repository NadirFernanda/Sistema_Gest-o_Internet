<!doctype html>
<html lang="pt">
<head><meta charset="utf-8"><title>Histórico de pagamentos: {{ $site->nome }}</title></head>
<body style="font-family:DejaVu Sans,sans-serif;color:#222;">
    <h1>Histórico de pagamentos: {{ $site->nome }}</h1>
    <p>Gerado em {{ now()->format('d/m/Y H:i') }}</p>
    @include('relatorios.site-pagamentos-content')
</body>
</html>
