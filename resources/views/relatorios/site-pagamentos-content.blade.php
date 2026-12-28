<div class="sg-report-summary">
    <div class="sg-report-stat"><span>Registos</span><strong>{{ $summary['records'] }}</strong></div>
    <div class="sg-report-stat"><span>Pagamentos aprovados</span><strong>{{ $summary['approved'] }}</strong></div>
    <div class="sg-report-stat"><span>Valor recebido</span><strong>{{ number_format($summary['received'], 2, ',', '.') }} Kz</strong></div>
</div>

<p style="color:#666;font-size:13px;">Este histórico cobre apenas cobranças e transações já registadas no sistema de gestão. As compras feitas na loja pelo GPO da EMIS ainda não aparecem por site, porque as encomendas da loja não guardam o site do hotspot. Apenas pagamentos aprovados ou cobranças marcadas como pagas entram no valor recebido.</p>

<div class="sg-report-table">
    <table class="site-payments-table">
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
