<?php

namespace App\Http\Controllers;

use App\Exports\SiteReportExport;
use App\Exports\SitePaymentsExport;
use App\Models\Cliente;
use App\Models\Cobranca;
use App\Models\MikroTikSite;
use App\Models\Pagamento;
use App\Models\Plano;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class SiteReportController extends Controller
{
    public function show(MikroTikSite $site)
    {
        return view('relatorios.site', $this->reportData($site));
    }

    public function pdf(MikroTikSite $site)
    {
        $data = $this->reportData($site);

        return Pdf::loadView('relatorios.site-pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download($this->filename($site, 'pdf'));
    }

    public function excel(MikroTikSite $site)
    {
        return Excel::download(new SiteReportExport($this->reportData($site)), $this->filename($site, 'xlsx'));
    }

    public function payments(MikroTikSite $site)
    {
        return view('relatorios.site-pagamentos', $this->paymentData($site));
    }

    public function paymentsPdf(MikroTikSite $site)
    {
        return Pdf::loadView('relatorios.site-pagamentos-pdf', $this->paymentData($site))
            ->setPaper('a4', 'landscape')
            ->download($this->paymentFilename($site, 'pdf'));
    }

    public function paymentsExcel(MikroTikSite $site)
    {
        return Excel::download(new SitePaymentsExport($this->paymentData($site)), $this->paymentFilename($site, 'xlsx'));
    }

    private function reportData(MikroTikSite $site): array
    {
        $clientes = Cliente::where('mikrotik_site_id', $site->id)->orderBy('nome')->get();
        $clienteIds = $clientes->pluck('id');
        $planos = Plano::with('cliente:id,nome')
            ->whereIn('cliente_id', $clienteIds)->orderBy('id')->get();
        $cobrancas = Cobranca::with('cliente:id,nome')
            ->whereIn('cliente_id', $clienteIds)->orderByDesc('id')->get();

        return [
            'site' => $site,
            'clientes' => $clientes,
            'planos' => $planos,
            'cobrancas' => $cobrancas,
            'resumo' => [
                'clientes' => $clientes->count(),
                'planos' => $planos->count(),
                'planos_ativos' => $planos->where('estado', 'Ativo')->count(),
                'cobrancas' => $cobrancas->count(),
                'cobrancas_pagas' => $cobrancas->where('status', 'pago')->count(),
                'valor_pago' => $cobrancas->where('status', 'pago')->sum('valor'),
                'valor_pendente' => $cobrancas->whereIn('status', ['pendente', 'atrasado'])->sum('valor'),
            ],
        ];
    }

    private function filename(MikroTikSite $site, string $extension): string
    {
        return 'relatorio_site_'.$site->id.'_'.now()->format('Y-m-d').'.'.$extension;
    }

    private function paymentData(MikroTikSite $site): array
    {
        $gatewayPayments = Pagamento::with('cobranca.cliente:id,nome')
            ->whereHas('cobranca.cliente', fn ($query) => $query->where('mikrotik_site_id', $site->id))
            ->get()
            ->map(fn (Pagamento $payment) => [
                'date' => $payment->processado_em ?? $payment->created_at,
                'sort_date' => $payment->processado_em ?? $payment->created_at,
                'client' => $payment->cobranca?->cliente?->nome,
                'charge_id' => $payment->cobranca_id,
                'source' => 'Pagamento online no SG',
                'status' => match ($payment->status) {
                    'aprovado' => 'Aprovado',
                    'pendente' => 'Pendente',
                    'processando' => 'Em processamento',
                    'recusado' => 'Recusado',
                    'expirado' => 'Expirado',
                    default => 'Erro',
                },
                'approved' => $payment->status === 'aprovado',
                'amount' => $payment->valor,
                'reference' => $payment->merchant_transaction_id,
            ]);

        // Cobranças pagas sem transação aprovada representam pagamentos registados fora da integração online do SG.
        $manualPayments = Cobranca::with('cliente:id,nome')
            ->whereHas('cliente', fn ($query) => $query->where('mikrotik_site_id', $site->id))
            ->where('status', 'pago')
            ->whereDoesntHave('pagamentos', fn ($query) => $query->where('status', 'aprovado'))
            ->get()
            ->map(fn (Cobranca $charge) => [
                'date' => $charge->data_pagamento,
                'sort_date' => $charge->data_pagamento ?? $charge->created_at,
                'client' => $charge->cliente?->nome,
                'charge_id' => $charge->id,
                'source' => 'Registo manual',
                'status' => 'Pago',
                'approved' => true,
                'amount' => $charge->valor,
                'reference' => null,
            ]);

        $payments = $gatewayPayments->concat($manualPayments)
            ->sortByDesc(fn ($row) => $row['sort_date']?->getTimestamp() ?? 0)
            ->values();
        $approved = $payments->where('approved', true);

        return [
            'site' => $site,
            'payments' => $payments,
            'summary' => [
                'records' => $payments->count(),
                'approved' => $approved->count(),
                'received' => round($approved->sum(fn ($row) => (float) $row['amount']), 2),
            ],
        ];
    }

    private function paymentFilename(MikroTikSite $site, string $extension): string
    {
        return 'historico_pagamentos_site_'.$site->id.'_'.now()->format('Y-m-d').'.'.$extension;
    }
}
