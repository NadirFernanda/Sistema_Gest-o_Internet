<?php

namespace App\Http\Controllers;

use App\Exports\SiteReportExport;
use App\Models\Cliente;
use App\Models\Cobranca;
use App\Models\MikroTikSite;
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
}
