<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reports\ReportFilterRequest;
use App\Services\AnalyticsService;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, AnalyticsService $analytics)
    {
        $from = $request->validated('from');
        $to = $request->validated('to');

        return view('reports.index', [
            'matrix' => $analytics->getMenuProfitabilityMatrix($from, $to),
            'forecast' => $analytics->getWmaIngredientForecast(7),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function exportCsv(ReportFilterRequest $request, AnalyticsService $analytics)
    {
        $type = $request->query('type', 'menu');
        if (! in_array($type, ['menu', 'ingredients', 'capacity'], true)) {
            abort(422, 'Jenis laporan CSV tidak valid.');
        }
        $data = match ($type) {
            'menu' => $analytics->getMenuProfitabilityMatrix($request->query('from'), $request->query('to')),
            'ingredients' => $analytics->getWmaIngredientForecast(7),
            'capacity' => $analytics->getCapacityBottlenecks(7),
            default => abort(422),
        };

        $filename = 'dapurflow-'.$type.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($data, $type) {
            echo "\xEF\xBB\xBF";
            $output = fopen('php://output', 'w');
            if ($type === 'menu') {
                fputcsv($output, ['Nama Menu', 'Kuadran', 'Qty', 'Revenue', 'HPP', 'Profit', 'Margin']);
                foreach ($data as $row) {
                    fputcsv($output, array_map([$this, 'sanitizeCsvCell'], [
                        $row['name'], $row['quadrant'], $row['total_qty'], $row['total_revenue'],
                        $row['total_hpp'], $row['gross_profit'], $row['margin_pct'].'%',
                    ]));
                }
            } elseif ($type === 'ingredients') {
                fputcsv($output, ['Kode', 'Bahan', 'Satuan', 'Forecast', 'Scheduled', 'Stok', 'Beli']);
                foreach ($data as $row) {
                    fputcsv($output, array_map([$this, 'sanitizeCsvCell'], [
                        $row['code'], $row['name'], $row['unit'], $row['forecast_qty'],
                        $row['scheduled_qty'], $row['current_stock'], $row['recommended_buy'],
                    ]));
                }
            } else {
                fputcsv($output, ['Tanggal', 'Porsi', 'Kapasitas', 'Status']);
                foreach ($data as $row) {
                    fputcsv($output, array_map([$this, 'sanitizeCsvCell'], [
                        $row['event_date'], $row['total_portions'], $row['capacity'], $row['status'],
                    ]));
                }
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function sanitizeCsvCell(string|int|float $value): string
    {
        $value = (string) $value;
        if ($value !== '' && str_contains("=+-@\t\r", $value[0])) {
            return "'".$value;
        }

        return $value;
    }
}
