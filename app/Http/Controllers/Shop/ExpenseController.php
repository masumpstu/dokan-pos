<?php

namespace App\Http\Controllers\Shop;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\CashService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/** Expense ledger and other-income ledger (same table, "kind" column). Every entry also goes to the cashbox. */
class ExpenseController extends Controller
{
    protected function kind(Request $request): string
    {
        return $request->routeIs('incomes.*') ? 'income' : 'expense';
    }

    public function index(Request $request)
    {
        $kind = $this->kind($request);
        ExpenseCategory::ensureDefaults();
        [$from, $to] = Period::range($request);
        $q = Expense::with(['category', 'contact'])->where('kind', $kind)->whereBetween('expense_date', [$from->toDateString(), $to->toDateString().' 23:59:59']);
        if ($request->filled('category')) {
            $q->where('expense_category_id', $request->category);
        }
        $total = (clone $q)->sum('amount');
        $byCat = (clone $q)->selectRaw('expense_category_id, sum(amount) s')->groupBy('expense_category_id')->with('category')->get();
        if ($request->export) {
            $rows = $q->latest('expense_date')->get()->map(fn ($e) => [$e->expense_date->toDateString(), $e->category?->name, (float) $e->amount, pay_label($e->payment_method), $e->note])->all();

            return Excel::download(new ArrayExport($rows, [__('তারিখ'), __('খাত'), __('টাকা'), __('পেমেন্ট'), __('নোট')], $kind), "$kind.xlsx");
        }
        $items = $q->latest('expense_date')->latest('id')->paginate(25)->withQueryString();
        $categories = ExpenseCategory::where('kind', $kind)->orderBy('name')->get();
        $editing = $request->filled('edit') ? Expense::where('kind', $kind)->find($request->edit) : null;

        return view('ledger.expenses', compact('items', 'categories', 'kind', 'total', 'byCat', 'from', 'to', 'editing'));
    }

    protected function validated(Request $request): array
    {
        $request->merge(['amount' => toEn($request->amount)]);

        return $request->validate([
            'amount' => 'required|numeric|min:0.01', 'expense_category_id' => 'nullable|integer', 'new_category' => 'nullable|string|max:100',
            'payment_method' => 'nullable|in:cash,bkash,nagad,rocket,card,bank', 'expense_date' => 'required|date', 'note' => 'nullable|string|max:255',
        ]);
    }

    public function store(Request $request, CashService $cash)
    {
        $kind = $this->kind($request);
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $kind, $cash) {
            $e = Expense::create($this->attrs($data, $kind) + ['user_id' => auth()->id()]);
            $this->toCash($e, $cash);
        });

        return back()->with('success', $kind === 'income' ? __('আয় যোগ হয়েছে।') : __('খরচ যোগ হয়েছে।'));
    }

    public function update(Request $request, Expense $expense, CashService $cash)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $expense, $cash) {
            $expense->update($this->attrs($data, $expense->kind));
            $cash->removeFor($expense);
            $this->toCash($expense, $cash);
        });

        return redirect()->route($expense->kind === 'income' ? 'incomes.index' : 'expenses.index')->with('success', __('আপডেট হয়েছে।'));
    }

    public function destroy(Expense $expense, CashService $cash)
    {
        DB::transaction(function () use ($expense, $cash) {
            $cash->removeFor($expense);
            $expense->delete();
        });

        return back()->with('success', __('মুছে ফেলা হয়েছে।'));
    }

    protected function attrs(array $data, string $kind): array
    {
        $cat = $data['expense_category_id'] ?? null;
        if (! empty($data['new_category'])) {
            $cat = ExpenseCategory::firstOrCreate(['kind' => $kind, 'name' => $data['new_category']])->id;
        } elseif ($cat) {
            $cat = ExpenseCategory::where('kind', $kind)->findOrFail($cat)->id;
        }

        return ['kind' => $kind, 'expense_category_id' => $cat, 'amount' => $data['amount'], 'payment_method' => $data['payment_method'] ?? 'cash',
            'expense_date' => $data['expense_date'], 'note' => $data['note'] ?? null];
    }

    public function toCash(Expense $e, CashService $cash): void
    {
        $label = ($e->category?->name ?? ($e->kind === 'income' ? __('আয়') : __('খরচ'))).($e->note ? ' — '.$e->note : '');
        $source = $e->contact_id && $e->kind === 'expense' ? 'salary' : $e->kind;
        $cash->record($e->kind === 'income' ? 'in' : 'out', (float) $e->amount, $source, $e, $label, $e->payment_method,
            $e->expense_date->copy()->setTimeFrom(now()), $e->contact_id);
    }

    /** Employee salary payment = expense in "কর্মচারীর বেতন" category linked to the employee */
    public function salary(Request $request, Contact $contact, CashService $cash)
    {
        abort_unless($contact->type === 'employee', 404);
        $request->merge(['amount' => toEn($request->amount)]);
        $data = $request->validate(['amount' => 'required|numeric|min:1', 'month' => 'nullable|date_format:Y-m', 'note' => 'nullable|string|max:200']);
        ExpenseCategory::ensureDefaults();
        $cat = ExpenseCategory::firstOrCreate(['kind' => 'expense', 'name' => 'কর্মচারীর বেতন']);
        $note = trim(__('বেতন').' '.($data['month'] ? bdate(\Carbon\Carbon::parse($data['month'].'-01'), false) : '').' — '.$contact->name.' '.($data['note'] ?? ''));
        $e = Expense::create(['kind' => 'expense', 'expense_category_id' => $cat->id, 'contact_id' => $contact->id, 'amount' => $data['amount'],
            'payment_method' => 'cash', 'expense_date' => now()->toDateString(), 'note' => $note, 'user_id' => auth()->id()]);
        $this->toCash($e, $cash);

        return back()->with('success', __('বেতন পরিশোধ হয়েছে।'));
    }
}
