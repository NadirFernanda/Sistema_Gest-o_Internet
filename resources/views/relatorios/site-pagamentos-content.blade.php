<table class="site-payments-summary" style="width:100%;border-collapse:collapse;margin-bottom:18px;">
    <tr>
        <td><strong>Registos</strong><br>{{ $summary['records'] }}</td>
        <td><strong>Pagamentos aprovados</strong><br>{{ $summary['approved'] }}</td>
        <td><strong>Valor recebido</strong><br>{{ number_format($summary['received'], 2, ',', '.') }} Kz</td>
    </tr>
</table>

<p style="color:#666;font-size:13px;">Este histórico cobre apenas cobranças do sistema de gestão. Os registos online desta tabela pertencem à integração antiga Pay4All do SG. As compras feitas na loja pelo GPO da EMIS ainda não aparecem por site, porque as encomendas da loja não guardam o site do hotspot. Apenas pagamentos aprovados ou cobranças marcadas como pagas entram no valor recebido.</p>

<div style="overflow-x:auto;">
    <table class="site-payments-table" style="width:100%;border-collapse:collapse;background:#fff;">
        <thead><tr><th>Data</th><th>Cliente</th><th>Cobrança</th><th>Origem</th><th>Estado</th><th>Valor</th><th>Referência</th></tr></thead>
        <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td>{{ $payment['date']?->format($payment['source'] === 'Registo manual' ? 'd/m/Y' : 'd/m/Y H:i') ?? 'Sem data' }}</td>
                    <td>{{ $payment['client'] ?? '—' }}</td>
                    <td>{{ $payment['charge_id'] }}</td>
                    <td>{{ $payment['source'] }}</td>
                    <td>{{ $payment['status'] }}</td>
                    <td>{{ number_format($payment['amount'], 2, ',', '.') }} Kz</td>
                    <td>{{ $payment['reference'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Sem pagamentos registados neste site.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<style>
    .site-payments-summary td { border:1px solid #e5e7eb; padding:12px; background:#fff; font-size:14px; }
    .site-payments-table th, .site-payments-table td { border:1px solid #e5e7eb; padding:8px 10px; text-align:left; font-size:12px; }
    .site-payments-table th { background:#f8fafc; }
</style>
