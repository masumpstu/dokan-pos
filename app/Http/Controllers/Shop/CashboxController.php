<?php

namespace App\Http\Controllers\Shop;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\CashTransaction;
use App\Services\CashService;
use App\Support\Period;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class CashboxController extends Controller
{
    public function index(Request $request, CashService $cash)
    {
        [$from, $to] = Period::range($request, 'today');
        $q = CashTransaction::with('contact', 'user')->whereBetween('txn_date', [$from, $to]);
        if (in_array($request->direction, ['in', 'out'])) {
            $q->where('direction', $request->direction);
        }
        if ($request->filled('source')) {
            $q->where('source', $request->source);
        }
        if ($request->filled('method')) {
            $q->where('payment_method', $request->method);
        }
        $sum = (clone $q)->selectRaw("count(*) c, sum(case when direction='in' then amount else 0 end) i, sum(case when direction='out' then amount else 0 end) o")->first();
        if ($request->export) {
            $rows = $q->latest('txn_date')->get()->map(fn ($t) => [$t->txn_date->format('Y-m-d H:i'), __(CashTransaction::SOURCES[$t->source] ?? $t->source),
                $t->direction === 'in' ? __('ক্যাশ ইন') : __('ক্যাশ আউট'), pay_label($t->payment_method), $t->note, $t->signed()])->all();

            return Excel::download(new ArrayExport($rows, [__('তারিখ'), __('উৎস'), __('ধরন'), __('মাধ্যম'), __('নোট'), __('টাকা')], 'Cashbox'), 'cashbox.xlsx');
        }
        $txns = $q->latest('txn_date')->latest('id')->paginate(30)->withQueryString();
        $balance = $cash->balance();
        $byMethod = CashTransaction::selectRaw("payment_method, sum(case when direction='in' then amount else -amount end) b")->groupBy('payment_method')->pluck('b', 'payment_method');

        return view('cashbox.index', compact('txns', 'sum', 'balance', 'byMethod', 'from', 'to'));
    }

    public function store(Request $request, CashService $cash)
    {
        $request->merge(['amount' => toEn($request->amount)]);
        $data = $request->validate(['direction' => 'required|in:in,out', 'amount' => 'required|numeric|min:0.01', 'note' => 'required|string|max:255',
            'payment_method' => 'nullable|in:cash,bkash,nagad,rocket,card,bank', 'txn_date' => 'nullable|date']);
        $cash->record($data['direction'], (float) $data['amount'], 'manual', null, $data['note'], $data['payment_method'] ?? 'cash', $data['txn_date'] ?? now());

        return back()->with('success', __('এন্ট্রি যোগ হয়েছে।'));
    }

    public function destroy(CashTransaction $txn)
    {
        abort_unless($txn->source === 'manual', 403, __('শুধু ম্যানুয়াল এন্ট্রি মোছা যায়।'));
        $txn->delete();

        return back()->with('success', __('মুছে ফেলা হয়েছে।'));
    }
}
