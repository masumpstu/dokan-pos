<?php

namespace App\Http\Controllers\Shop;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Support\Period;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/** Sales ledger and purchase ledger with filters by date, contact and payment type. */
class LedgerController extends Controller
{
    public function sales(Request $request)
    {
        return $this->ledger($request, ['sale', 'quick_sale', 'sale_return'], 'sales');
    }

    public function purchases(Request $request)
    {
        return $this->ledger($request, ['purchase', 'purchase_return'], 'purchases');
    }

    protected function ledger(Request $request, array $types, string $kind)
    {
        [$from, $to] = Period::range($request);
        $q = Invoice::with('contact')->whereIn('type', $request->filled('type') && in_array($request->type, $types) ? [$request->type] : $types)
            ->whereBetween('invoice_date', [$from, $to]);
        if ($request->filled('contact')) {
            $q->where('contact_id', $request->contact);
        }
        if ($request->payment === 'due') {
            $q->where('due', '>', 0);
        } elseif ($request->payment === 'paid') {
            $q->where('due', '<=', 0);
        } elseif ($request->filled('payment')) {
            $q->where('payment_method', $request->payment);
        }
        if ($s = trim((string) $request->q)) {
            $q->where(fn ($w) => $w->where('number', 'like', "%$s%")->orWhere('customer_name', 'like', "%$s%")
                ->orWhereHas('contact', fn ($c) => $c->where('name', 'like', "%$s%")->orWhere('phone', 'like', '%'.toEn($s).'%')));
        }
        $sumQ = (clone $q);
        $sign = "CASE WHEN type IN ('sale_return','purchase_return') THEN -1 ELSE 1 END";
        $sum = $sumQ->selectRaw("count(*) c, sum(total*$sign) t, sum(paid*$sign) p, sum(due*$sign) d, sum((total-vat-shipping-cost_total)*$sign) profit")->reorder()->first();
        if ($request->export) {
            $rows = $q->orderByDesc('invoice_date')->get()->map(fn ($i) => [$i->number, $i->invoice_date->format('Y-m-d H:i'), __($i->typeLabel()), $i->partyName(),
                (float) $i->total, (float) $i->paid, (float) $i->due, pay_label($i->payment_method)])->all();

            return Excel::download(new ArrayExport($rows, [__('নং'), __('তারিখ'), __('ধরন'), __('কন্টাক্ট'), __('মোট'), __('পরিশোধ'), __('বাকি'), __('পেমেন্ট')], $kind), "$kind-ledger.xlsx");
        }
        $invoices = $q->orderByDesc('invoice_date')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('ledger.invoices', compact('invoices', 'sum', 'kind', 'types', 'from', 'to'));
    }
}
