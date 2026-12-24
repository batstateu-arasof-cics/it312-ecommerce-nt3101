<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Contracts\InventoryServiceInterface;
use App\Contracts\ReportServiceInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(ReportServiceInterface $reports, InventoryServiceInterface $inventory)
    {
        $summary = $reports->salesSummary();
        $lowStock = $inventory->lowStock(); // empty until Inventory team implements it

        return view('dashboard::index', compact('summary', 'lowStock'));
    }

    
    public function report(Request $request, ReportServiceInterface $reports)
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $summary = $reports->salesSummary(
            $validated['from'] ?? null,
            $validated['to'] ?? null
        );

        return view('dashboard::reports.sales', compact('summary', 'validated'));
    }
    
    public function export(Request $request, ReportServiceInterface $reports)
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $summary = $reports->salesSummary(
            $validated['from'] ?? null,
            $validated['to'] ?? null
        );

        return response()->streamDownload(function () use ($summary, $validated) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['Sales Report']);
            fputcsv($file, ['Start Date', $validated['from'] ?? 'All dates']);
            fputcsv($file, ['End Date', $validated['to'] ?? 'All dates']);
            fputcsv($file, []);
            fputcsv($file, ['Metric', 'Value']);

            fputcsv($file, ['Total Sales', number_format($summary['total_sales'], 2, '.', '')]);
            fputcsv($file, ['Total Orders', $summary['order_count']]);

            fclose($file);
        }, 'sales-report.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
