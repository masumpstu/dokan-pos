<?php

namespace App\Services;

use App\Models\CashTransaction;
use App\Models\Contact;
use App\Models\DueEntry;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** All report numbers. Every query is scoped to the current shop (global scope or explicit shop_id). */
class ReportService
{
    protected function inv(Carbon $from, Carbon $to, array $types)
    {
        return Invoice::whereIn('type', $types)->whereBetween('invoice_date', [$from, $to]);
    }

    public function summary(Carbon $from, Carbon $to): array
    {
        $sales = (float) $this->inv($from, $to, ['sale', 'quick_sale'])->sum('total');
        $saleReturns = (float) $this->inv($from, $to, ['sale_return'])->sum('total');
        $salesVat = (float) $this->inv($from, $to, ['sale', 'quick_sale'])->sum(DB::raw('vat + shipping'));
        $cost = (float) $this->inv($from, $to, ['sale', 'quick_sale'])->sum('cost_total') - (float) $this->inv($from, $to, ['sale_return'])->sum('cost_total');
        $purchases = (float) $this->inv($from, $to, ['purchase'])->sum('total') - (float) $this->inv($from, $to, ['purchase_return'])->sum('total');
        $cash = CashTransaction::whereBetween('txn_date', [$from, $to])->selectRaw('source, direction, sum(amount) s')->groupBy('source', 'direction')->get();
        $c = fn ($src, $dir) => (float) ($cash->first(fn ($r) => $r->source === $src && $r->direction === $dir)?->s ?? 0);
        $expenses = (float) Expense::where('kind', 'expense')->whereBetween('expense_date', [$from->toDateString(), $to->toDateString().' 23:59:59'])->sum('amount');
        $income = (float) Expense::where('kind', 'income')->whereBetween('expense_date', [$from->toDateString(), $to->toDateString().' 23:59:59'])->sum('amount');
        $netSales = $sales - $saleReturns;
        $gross = round($netSales - $salesVat - $cost, 2);
        $r = [
            'sales' => $sales, 'sale_returns' => $saleReturns, 'net_sales' => $netSales,
            'cash_sales' => $c('sale', 'in') + $c('online_order', 'in'), 'due_collected' => $c('due_received', 'in'),
            'cash_purchases' => $c('purchase', 'out'), 'supplier_due_paid' => $c('due_paid', 'out'),
            'purchases' => $purchases, 'other_income' => $c('income', 'in'), 'other_expenses' => $c('expense', 'out') + $c('salary', 'out'),
            'refunds' => $c('sale_return', 'out') - $c('purchase_return', 'in'), 'manual_in' => $c('manual', 'in'), 'manual_out' => $c('manual', 'out'),
            'expenses' => $expenses, 'income' => $income, 'cost' => $cost, 'gross_profit' => $gross,
            'net_profit' => round($gross + $income - $expenses, 2),
            'sale_count' => $this->inv($from, $to, ['sale', 'quick_sale'])->count(),
            'sales_due' => (float) $this->inv($from, $to, ['sale', 'quick_sale'])->sum('due'),
        ];
        // Overall balance = cash sales + due collected + other income − cash purchases − supplier due paid − other expenses − refunds
        $r['balance'] = round($r['cash_sales'] + $r['due_collected'] + $r['other_income'] - $r['cash_purchases'] - $r['supplier_due_paid'] - $r['other_expenses'] - $r['refunds'], 2);

        return $r;
    }

    public function dashboard(Carbon $from, Carbon $to): array
    {
        $s = $this->summary($from, $to);
        $rec = (float) Contact::where('balance', '>', 0)->sum('balance');
        $pay = (float) -Contact::where('balance', '<', 0)->sum('balance');
        $stock = (float) Product::where('track_stock', true)->where('stock', '>', 0)->sum(DB::raw('stock * purchase_price'));

        return $s + ['receivable' => $rec, 'payable' => $pay, 'stock_value' => $stock, 'cash_balance' => app(CashService::class)->balance()];
    }

    /** Sales vs purchases series for the chart: by day (≤ 62 days) or by month */
    public function chart(Carbon $from, Carbon $to): array
    {
        if ($from->year < 2001) {
            $first = Invoice::min('invoice_date');
            $from = $first ? Carbon::parse($first)->startOfMonth() : now()->startOfYear();
        }
        $daily = $from->diffInDays($to) <= 62;
        $labels = [];
        $sales = [];
        $purch = [];
        $rows = Invoice::whereIn('type', ['sale', 'quick_sale', 'purchase'])->whereBetween('invoice_date', [$from, $to])->get(['type', 'total', 'invoice_date']);
        $cursor = $from->copy()->startOfDay();
        while ($cursor <= $to) {
            $key = $daily ? $cursor->format('Y-m-d') : $cursor->format('Y-m');
            $labels[$key] = $daily ? num($cursor->format('d')).' '.mb_substr(\App\Support\BanglaDate::EN_MONTHS[$cursor->month - 1], 0, 3) : \App\Support\BanglaDate::EN_MONTHS[$cursor->month - 1].' '.num($cursor->format('y'));
            $sales[$key] = 0;
            $purch[$key] = 0;
            $daily ? $cursor->addDay() : $cursor->addMonthNoOverflow()->startOfMonth();
        }
        foreach ($rows as $r) {
            $key = $daily ? $r->invoice_date->format('Y-m-d') : $r->invoice_date->format('Y-m');
            if (! isset($sales[$key])) {
                continue;
            }
            $r->type === 'purchase' ? $purch[$key] += (float) $r->total : $sales[$key] += (float) $r->total;
        }
        if (app()->getLocale() === 'en' || numeral_mode() === 'en') {
            $labels = array_combine(array_keys($labels), array_keys($labels));
        }

        return ['labels' => array_values($labels), 'sales' => array_values($sales), 'purchases' => array_values($purch)];
    }

    /**
     * Sub-reports in one shape: [title, headings, rows, totals(row|null), numericCols]
     */
    public function table(string $type, Carbon $from, Carbon $to): array
    {
        $d = fn ($c) => Carbon::parse($c)->format('Y-m-d');
        switch ($type) {
            case 'sales':
            case 'purchases':
                $types = $type === 'sales' ? ['sale', 'quick_sale', 'sale_return'] : ['purchase', 'purchase_return'];
                $rows = $this->inv($from, $to, $types)->with('contact')->orderBy('invoice_date')->get()->map(fn ($i) => [
                    $i->number, bdate($i->invoice_date), __($i->typeLabel()), $i->partyName(), $this->s($i, 'total'), $this->s($i, 'paid'), $this->s($i, 'due'),
                ] + ($type === 'sales' ? [7 => $this->s($i, 'profit')] : []))->all();
                $h = [__('নং'), __('তারিখ'), __('ধরন'), $type === 'sales' ? __('কাস্টমার') : __('সাপ্লায়ার'), __('মোট'), __('পরিশোধ'), __('বাকি')];
                if ($type === 'sales') {
                    $h[] = __('লাভ');
                }

                return [$type === 'sales' ? __('বিক্রির রিপোর্ট') : __('কেনার রিপোর্ট'), $h, $rows, $this->sumCols($rows, $type === 'sales' ? [4, 5, 6, 7] : [4, 5, 6]), $type === 'sales' ? [4, 5, 6, 7] : [4, 5, 6]];

            case 'stock':
                $rows = Product::with('category')->where('track_stock', true)->orderBy('name')->get()->map(fn ($p) => [
                    $p->name, $p->category?->name, (float) $p->stock, $p->unit, (float) $p->purchase_price, (float) $p->sale_price, round($p->stockValue(), 2), round((float) $p->stock * (float) $p->sale_price, 2),
                ])->all();

                return [__('স্টক রিপোর্ট'), [__('পণ্য'), __('ক্যাটাগরি'), __('স্টক'), __('একক'), __('ক্রয় মূল্য'), __('বিক্রয় মূল্য'), __('স্টক মূল্য (ক্রয়)'), __('স্টক মূল্য (বিক্রয়)')], $rows, $this->sumCols($rows, [6, 7]), [4, 5, 6, 7]];

            case 'products':
                $rows = $this->itemAgg($from, $to)->map(fn ($r) => [$r->name, (float) $r->q, round((float) $r->amount, 2), round((float) $r->cost, 2), round((float) $r->amount - (float) $r->cost, 2)])->all();

                return [__('পণ্যভিত্তিক বিক্রি'), [__('পণ্য'), __('বিক্রি (পরিমাণ)'), __('বিক্রি (টাকা)'), __('খরচ'), __('লাভ')], $rows, $this->sumCols($rows, [2, 3, 4]), [2, 3, 4]];

            case 'top_customers':
                $rows = $this->inv($from, $to, ['sale', 'quick_sale'])->whereNotNull('contact_id')->selectRaw('contact_id, count(*) c, sum(total) t, sum(due) d')
                    ->groupBy('contact_id')->orderByDesc('t')->limit(100)->with('contact')->get()
                    ->map(fn ($r) => [$r->contact?->name, $r->contact?->phone, (int) $r->c, round((float) $r->t, 2), round((float) ($r->contact?->balance ?? 0), 2)])->all();

                return [__('শীর্ষ কাস্টমার'), [__('নাম'), __('মোবাইল'), __('ইনভয়েস'), __('মোট কেনা'), __('বর্তমান বাকি')], $rows, $this->sumCols($rows, [3]), [3, 4]];

            case 'top_employees':
                $rows = $this->inv($from, $to, ['sale', 'quick_sale'])->whereNotNull('user_id')->selectRaw('user_id, count(*) c, sum(total) t, sum(total - vat - shipping - cost_total) p')
                    ->groupBy('user_id')->orderByDesc('t')->with('user')->get()->map(fn ($r) => [$r->user?->name, $r->user?->phone, (int) $r->c, round((float) $r->t, 2), round((float) $r->p, 2)])->all();

                return [__('শীর্ষ কর্মী (বিক্রি অনুযায়ী)'), [__('নাম'), __('মোবাইল'), __('বিক্রি সংখ্যা'), __('মোট বিক্রি'), __('লাভ')], $rows, $this->sumCols($rows, [3, 4]), [3, 4]];

            case 'profit_loss':
                $s = $this->summary($from, $to);
                $rows = [[__('মোট বিক্রি'), $s['sales']], [__('(−) বিক্রি ফেরত'), -$s['sale_returns']], [__('নিট বিক্রি'), $s['net_sales']],
                    [__('(−) বিক্রিত পণ্যের খরচ (COGS)'), -$s['cost']], [__('(−) ভ্যাট ও ডেলিভারি চার্জ'), -round($s['net_sales'] - $s['cost'] - $s['gross_profit'], 2)],
                    [__('মোট লাভ (Gross Profit)'), $s['gross_profit']], [__('(+) অন্যান্য আয়'), $s['income']], [__('(−) খরচ'), -$s['expenses']]];
                foreach (Expense::with('category')->where('kind', 'expense')->whereBetween('expense_date', [$from->toDateString(), $to->toDateString().' 23:59:59'])
                    ->selectRaw('expense_category_id, sum(amount) s')->groupBy('expense_category_id')->get() as $e) {
                    $rows[] = ['    · '.__($e->category?->name ?? 'অন্যান্য'), -(float) $e->s];
                }

                return [__('লাভ-ক্ষতি'), [__('বিবরণ'), __('টাকা')], $rows, [__('নিট লাভ / ক্ষতি'), $s['net_profit']], [1]];

            case 'expense':
            case 'income':
                $rows = Expense::with('category')->where('kind', $type)->whereBetween('expense_date', [$from->toDateString(), $to->toDateString().' 23:59:59'])->orderBy('expense_date')->get()
                    ->map(fn ($e) => [bdate($e->expense_date, false), __($e->category?->name ?? '—'), $e->note, pay_label($e->payment_method), (float) $e->amount])->all();

                return [$type === 'expense' ? __('খরচের রিপোর্ট') : __('আয়ের রিপোর্ট'), [__('তারিখ'), __('খাত'), __('নোট'), __('মাধ্যম'), __('টাকা')], $rows, $this->sumCols($rows, [4]), [4]];

            case 'suppliers':
                $rows = Contact::where('type', 'supplier')->orderBy('name')->get()->map(function ($c) use ($from, $to) {
                    $p = Invoice::where('contact_id', $c->id)->where('type', 'purchase')->whereBetween('invoice_date', [$from, $to]);

                    return [$c->name, $c->phone, (int) (clone $p)->count(), round((float) (clone $p)->sum('total'), 2), round((float) (clone $p)->sum('paid'), 2),
                        round(abs((float) DueEntry::where('contact_id', $c->id)->where('type', 'gave')->whereBetween('entry_date', [$from, $to])->sum('amount')), 2), round(-(float) $c->balance, 2)];
                })->all();

                return [__('সাপ্লায়ার রিপোর্ট'), [__('নাম'), __('মোবাইল'), __('কেনা সংখ্যা'), __('মোট কেনা'), __('কেনার সময় পরিশোধ'), __('বাকি পরিশোধ'), __('বর্তমান দেনা')], $rows, $this->sumCols($rows, [3, 4, 5, 6]), [3, 4, 5, 6]];

            case 'due':
                $rows = Contact::where('balance', '!=', 0)->orderByDesc('balance')->get()->map(fn ($c) => [$c->name, __(Contact::TYPES[$c->type]), $c->phone,
                    $c->balance > 0 ? (float) $c->balance : 0, $c->balance < 0 ? (float) -$c->balance : 0])->all();

                return [__('বাকির রিপোর্ট'), [__('নাম'), __('ধরন'), __('মোবাইল'), __('পাবো'), __('দেবো')], $rows, $this->sumCols($rows, [3, 4]), [3, 4]];
        }
        abort(404);
    }

    public function itemAgg(Carbon $from, Carbon $to, int $limit = 1000)
    {
        return InvoiceItem::query()->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.shop_id', Tenant::id())->whereNull('invoices.deleted_at')->where('invoices.type', 'sale')
            ->whereBetween('invoices.invoice_date', [$from, $to])
            ->selectRaw('invoice_items.product_id, max(invoice_items.name) name, sum(invoice_items.qty - invoice_items.returned_qty) q, sum(invoice_items.total * (invoice_items.qty - invoice_items.returned_qty) / invoice_items.qty) amount, sum(invoice_items.unit_cost * (invoice_items.qty - invoice_items.returned_qty)) cost')
            ->groupBy('invoice_items.product_id')->orderByDesc('amount')->limit($limit)->get();
    }

    protected function s(Invoice $i, string $f): float
    {
        $sign = str_ends_with($i->type, 'return') ? -1 : 1;

        return $sign * ($f === 'profit' ? $i->profit() : (float) $i->{$f});
    }

    protected function sumCols(array $rows, array $cols): ?array
    {
        if (! $rows) {
            return null;
        }
        $n = count(reset($rows));
        $t = array_fill(0, $n, '');
        $t[0] = __('মোট');
        foreach ($cols as $c) {
            $t[$c] = round(array_sum(array_map(fn ($r) => (float) ($r[$c] ?? 0), $rows)), 2);
        }

        return $t;
    }
}
