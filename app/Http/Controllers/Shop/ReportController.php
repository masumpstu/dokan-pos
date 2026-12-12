<?php

namespace App\Http\Controllers\Shop;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Services\PdfService;
use App\Services\ReportService;
use App\Support\Period;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public const REPORTS = [
        'sales' => ['বিক্রি', 'cart', 'bg-emerald-500'], 'purchases' => ['কেনা', 'bag', 'bg-blue-600'], 'stock' => ['স্টক', 'layers', 'bg-teal-500'],
        'products' => ['পণ্য', 'box', 'bg-orange-500'], 'top_customers' => ['শীর্ষ কাস্টমার', 'users', 'bg-indigo-500'],
        'top_employees' => ['শীর্ষ কর্মী', 'shield', 'bg-slate-600'], 'profit_loss' => ['লাভ-ক্ষতি', 'chart', 'bg-violet-500'],
        'expense' => ['খরচ', 'wallet', 'bg-red-500'], 'suppliers' => ['সাপ্লায়ার', 'truck', 'bg-cyan-600'], 'income' => ['আয়', 'gift', 'bg-lime-600'],
        'due' => ['বাকি', 'book', 'bg-rose-500'],
    ];

    public function index(Request $request, ReportService $reports, PdfService $pdf)
    {
        [$from, $to] = Period::range($request, 'month');
        $s = $reports->summary($from, $to);
        if ($request->pdf) {
            return $pdf->download('pdf.summary', compact('s', 'from', 'to'), 'business-summary.pdf');
        }
        if ($request->export) {
            return Excel::download(new ArrayExport($this->summaryRows($s), [__('বিবরণ'), __('টাকা')], 'Summary'), 'business-summary.xlsx');
        }

        return view('reports.index', compact('s', 'from', 'to'));
    }

    public function summaryRows(array $s): array
    {
        return [[__('মোট বিক্রি'), $s['sales']], [__('নগদ বিক্রি'), $s['cash_sales']], [__('বাকি আদায়'), $s['due_collected']], [__('অন্যান্য আয়'), $s['other_income']],
            [__('নগদ কেনা'), $s['cash_purchases']], [__('সাপ্লায়ারকে বাকি পরিশোধ'), $s['supplier_due_paid']], [__('খরচ'), $s['other_expenses']],
            [__('ফেরত (নিট)'), $s['refunds']], [__('সামগ্রিক ব্যালান্স'), $s['balance']], [__('মোট লাভ'), $s['gross_profit']], [__('নিট লাভ'), $s['net_profit']]];
    }

    public function show(Request $request, string $type, ReportService $reports, PdfService $pdf)
    {
        abort_unless(array_key_exists($type, self::REPORTS), 404);
        [$from, $to] = Period::range($request, 'month');
        [$title, $headings, $rows, $totals, $money] = $reports->table($type, $from, $to);
        if ($request->export) {
            return Excel::download(new ArrayExport(array_merge($rows, $totals ? [$totals] : []), $headings, $type), "report-$type.xlsx");
        }
        $data = compact('title', 'headings', 'rows', 'totals', 'money', 'from', 'to', 'type');
        if ($request->pdf) {
            return $pdf->download('pdf.report', $data, "report-$type.pdf", 'A4', count($headings) > 6 ? 'L' : 'P');
        }

        return view('reports.show', $data);
    }
}
