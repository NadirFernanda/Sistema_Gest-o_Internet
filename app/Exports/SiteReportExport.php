<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class SiteReportExport implements WithMultipleSheets
{
    public function __construct(private array $data) {}

    public function sheets(): array
    {
        $resumo = $this->data['resumo'];

        return [
            new SiteReportSheet('Resumo', [
                ['Site', $this->data['site']->nome],
                ['Clientes', $resumo['clientes']],
                ['Planos', $resumo['planos']],
                ['Planos ativos', $resumo['planos_ativos']],
                ['Cobranças', $resumo['cobrancas']],
                ['Cobranças pagas', $resumo['cobrancas_pagas']],
                ['Valor pago (Kz)', $resumo['valor_pago']],
                ['Valor pendente (Kz)', $resumo['valor_pendente']],
            ]),
            new SiteReportSheet('Clientes', array_merge(
                [['ID', 'Nome', 'Email', 'Contacto', 'Documento']],
                $this->data['clientes']->map(fn ($c) => [$c->id, $c->nome, $c->email, $c->contato, $c->bi])->all()
            ), ['D', 'E']),
            new SiteReportSheet('Planos', array_merge(
                [['ID', 'Cliente', 'Plano', 'Estado', 'Username MikroTik', 'Preço (Kz)', 'Próxima renovação']],
                $this->data['planos']->map(fn ($p) => [
                    $p->id, $p->cliente?->nome, $p->nome, $p->estado,
                    $p->mikrotik_username, $p->preco, $p->proxima_renovacao?->format('Y-m-d'),
                ])->all()
            ), ['E']),
            new SiteReportSheet('Cobranças', array_merge(
                [['ID', 'Cliente', 'Descrição', 'Estado', 'Valor (Kz)', 'Vencimento', 'Pagamento']],
                $this->data['cobrancas']->map(fn ($c) => [
                    $c->id, $c->cliente?->nome, $c->descricao, $c->status,
                    $c->valor, $c->data_vencimento?->format('Y-m-d'), $c->data_pagamento?->format('Y-m-d'),
                ])->all()
            )),
        ];
    }
}

class SiteReportSheet extends DefaultValueBinder implements FromArray, WithTitle, ShouldAutoSize, WithCustomValueBinder
{
    public function __construct(private string $title, private array $rows, private array $stringColumns = []) {}

    public function title(): string { return $this->title; }

    public function array(): array { return $this->rows; }

    public function bindValue(Cell $cell, $value): bool
    {
        if (in_array($cell->getColumn(), $this->stringColumns, true)
            || (is_string($value) && preg_match('/^[=+\-@]/u', $value))) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
