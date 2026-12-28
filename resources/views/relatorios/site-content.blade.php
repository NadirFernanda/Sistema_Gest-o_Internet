<div class="sg-report-summary">
    @foreach([
        'Clientes' => $resumo['clientes'],
        'Planos' => $resumo['planos'],
        'Planos ativos' => $resumo['planos_ativos'],
        'Cobranças' => $resumo['cobrancas'],
        'Cobranças pagas' => $resumo['cobrancas_pagas'],
        'Valor pago' => number_format($resumo['valor_pago'], 2, ',', '.').' Kz',
        'Valor pendente' => number_format($resumo['valor_pendente'], 2, ',', '.').' Kz',
    ] as $label => $value)
        <div class="sg-report-stat">
            <span>{{ $label }}</span>
            <strong>{{ $value }}</strong>
        </div>
    @endforeach
</div>

<h2>Clientes</h2>
<div class="sg-report-table">
    <table>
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
<div class="sg-report-table">
    <table>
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
<div class="sg-report-table">
    <table>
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
