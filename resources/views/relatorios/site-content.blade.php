<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:22px;">
    @foreach([
        'Clientes' => $resumo['clientes'],
        'Planos' => $resumo['planos'],
        'Planos ativos' => $resumo['planos_ativos'],
        'Cobranças' => $resumo['cobrancas'],
        'Cobranças pagas' => $resumo['cobrancas_pagas'],
        'Valor pago' => number_format($resumo['valor_pago'], 2, ',', '.').' Kz',
        'Valor pendente' => number_format($resumo['valor_pendente'], 2, ',', '.').' Kz',
    ] as $label => $value)
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px;">
            <div style="color:#666;font-size:13px;">{{ $label }}</div>
            <strong style="display:block;margin-top:5px;font-size:20px;">{{ $value }}</strong>
        </div>
    @endforeach
</div>

<h2>Clientes</h2>
<div style="overflow-x:auto;margin-bottom:25px;">
    <table style="width:100%;border-collapse:collapse;background:#fff;">
        <thead><tr><th>ID</th><th>Nome</th><th>Contacto</th><th>Email</th></tr></thead>
        <tbody>
            @forelse($clientes as $cliente)
                <tr><td>{{ $cliente->id }}</td><td>{{ $cliente->nome }}</td><td>{{ $cliente->contato }}</td><td>{{ $cliente->email }}</td></tr>
            @empty
                <tr><td colspan="4">Sem clientes neste site.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<h2>Planos</h2>
<div style="overflow-x:auto;margin-bottom:25px;">
    <table style="width:100%;border-collapse:collapse;background:#fff;">
        <thead><tr><th>ID</th><th>Cliente</th><th>Plano</th><th>Estado</th><th>Preço</th><th>Próxima renovação</th></tr></thead>
        <tbody>
            @forelse($planos as $plano)
                <tr>
                    <td>{{ $plano->id }}</td><td>{{ $plano->cliente?->nome }}</td><td>{{ $plano->nome }}</td>
                    <td>{{ $plano->estado }}</td><td>{{ number_format($plano->preco, 2, ',', '.') }} Kz</td>
                    <td>{{ $plano->proxima_renovacao?->format('d/m/Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Sem planos neste site.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<h2>Cobranças</h2>
<div style="overflow-x:auto;margin-bottom:25px;">
    <table style="width:100%;border-collapse:collapse;background:#fff;">
        <thead><tr><th>ID</th><th>Cliente</th><th>Descrição</th><th>Estado</th><th>Valor</th><th>Vencimento</th></tr></thead>
        <tbody>
            @forelse($cobrancas as $cobranca)
                <tr>
                    <td>{{ $cobranca->id }}</td><td>{{ $cobranca->cliente?->nome }}</td><td>{{ $cobranca->descricao }}</td>
                    <td>{{ $cobranca->status }}</td><td>{{ number_format($cobranca->valor, 2, ',', '.') }} Kz</td>
                    <td>{{ $cobranca->data_vencimento?->format('d/m/Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Sem cobranças neste site.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<style>
    table th, table td { border:1px solid #e5e7eb; padding:8px 10px; text-align:left; font-size:13px; }
    table th { background:#f8fafc; }
    h2 { font-size:19px; margin:20px 0 9px; }
</style>
