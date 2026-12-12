<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class SitePaymentsExport extends DefaultValueBinder implements FromArray, WithTitle, ShouldAutoSize, WithCustomValueBinder
{
    public function __construct(private array $data) {}

    public function title(): string
    {
        return 'Pagamentos';
    }

    public function array(): array
    {
        $summary = $this->data['summary'];

        return array_merge([
            ['Site', $this->data['site']->nome],
            ['Registos', $summary['records']],
            ['Pagamentos aprovados', $summary['approved']],
            ['Valor recebido (Kz)', $summary['received']],
            ['Âmbito', 'Apenas cobranças do SG; pagamentos EMIS GPO da loja não estão associados a um site.'],
            [],
            ['Data', 'Cliente', 'Cobrança', 'Origem', 'Estado', 'Valor (Kz)', 'Referência'],
        ], $this->data['payments']->map(fn ($payment) => [
            $payment['date']?->format($payment['source'] === 'Registo manual' ? 'Y-m-d' : 'Y-m-d H:i') ?? '',
            $payment['client'],
            $payment['charge_id'],
            $payment['source'],
            $payment['status'],
            (float) $payment['amount'],
            $payment['reference'],
        ])->all());
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if ($cell->getColumn() === 'G'
            || (is_string($value) && preg_match('/^[=+\-@]/u', $value))) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
