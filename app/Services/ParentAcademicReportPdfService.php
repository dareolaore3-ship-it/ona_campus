<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;

final class ParentAcademicReportPdfService
{
    public function generate(array $report): string
    {
        return Pdf::loadView('parent.academic-report-pdf', compact('report'))
            ->setPaper('a4', 'portrait')
            ->output();
    }
}
