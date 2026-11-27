<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Http\Requests\ReportRequest;
use App\Services\Reports\ClinicReportService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ClinicReportService $reports) {}

    public function index(ReportRequest $request): View
    {
        Gate::authorize('viewReports');

        $range = $request->range();

        return view('reports.index', [
            'range' => $range,
            'reports' => collect(ReportType::cases())->mapWithKeys(fn (ReportType $type) => [
                $type->value => $this->reports->rows($type, $range),
            ])->all(),
        ]);
    }

    public function export(ReportRequest $request, ReportType $report): StreamedResponse
    {
        Gate::authorize('viewReports');

        $range = $request->range();
        $rows = $this->reports->rows($report, $range);
        $fileName = "reporte-{$report->value}-{$range->from->toDateString()}-{$range->to->toDateString()}.csv";

        return response()->streamDownload(function () use ($report, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel reconoce las tildes
            fputcsv($out, $report->headers(), escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map($this->neutralizeFormula(...), $row), escape: '');
            }
            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Excel evalúa como fórmula las celdas de texto que empiezan con = + - @ (o tabulación),
     * así que se les antepone una comilla. Los números se dejan tal cual.
     */
    private function neutralizeFormula(mixed $cell): mixed
    {
        if (is_string($cell) && ! is_numeric($cell) && preg_match('/^[=+\-@\t\r]/', $cell) === 1) {
            return "'".$cell;
        }

        return $cell;
    }
}
