<?php

namespace App\Http\Controllers\Assessor;

use App\Http\Controllers\Controller;
use App\Services\ApplicationReportService;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    public function export(ApplicationReportService $report): Response
    {
        return response($report->csv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$report->filename().'"',
        ]);
    }
}
