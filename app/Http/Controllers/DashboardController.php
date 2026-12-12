<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Product;
use App\Services\ReportService;
use App\Support\Period;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        $period = array_key_exists($request->period, Period::LABELS) ? $request->period : 'today';
        [$from, $to] = Period::of($period);
        $canMoney = can_do('dashboard.view');
        $d = $canMoney ? $reports->dashboard($from, $to) : [];
        $chart = $canMoney ? $reports->chart($period === 'today' ? now()->subDays(6)->startOfDay() : $from, $to) : null;
        $recent = can_do('sales.view') ? Invoice::with('contact')->whereIn('type', ['sale', 'quick_sale'])->latest('invoice_date')->limit(6)->get() : collect();
        $low = Product::lowStock()->orderBy('stock')->limit(6)->get();
        $top = $canMoney ? $reports->itemAgg($from, $to, 5) : collect();

        return view('dashboard.index', compact('d', 'chart', 'recent', 'low', 'top', 'period', 'from', 'to'));
    }
}
