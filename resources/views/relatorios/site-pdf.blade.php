<!doctype html>
<html lang="pt">
<head><meta charset="utf-8"><title>Relatório: {{ $site->nome }}</title></head>
<body style="font-family:DejaVu Sans,sans-serif;color:#222;">
    <h1>Relatório: {{ $site->nome }}</h1>
    <p>Gerado em {{ now()->format('d/m/Y H:i') }}</p>
    @include('relatorios.site-content')
</body>
</html>
