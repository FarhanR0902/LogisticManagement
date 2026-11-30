<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PasuruanReportExport implements WithMultipleSheets
{
    public function __construct(
        private $builder,   // PasuruanReportData::base()->whereIn('id', ...)
        private string $filterInfo = '',
        private bool $ringan = false
    ) {
    }

    public function sheets(): array
    {
        $data = new PasuruanReportData($this->builder);
        $data->ringan = $this->ringan;

        $summary = new LogistikReportSummary($data, $this->filterInfo);

        return [
            new LogistikReportDashboard($summary, $this->filterInfo),
            $summary,
            $data,
        ];
    }
}