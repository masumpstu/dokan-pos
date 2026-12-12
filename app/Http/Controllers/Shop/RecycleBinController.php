<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\CashService;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecycleBinController extends Controller
{
    protected const MODELS = ['products' => Product::class, 'invoices' => Invoice::class, 'contacts' => Contact::class, 'expenses' => Expense::class];

    public function index(Request $request)
    {
        $tab = array_key_exists($request->tab, self::MODELS) ? $request->tab : 'products';
        $items = (self::MODELS[$tab])::onlyTrashed()->latest('deleted_at')->paginate(25)->withQueryString();
        $counts = collect(self::MODELS)->map(fn ($m) => $m::onlyTrashed()->count());

        return view('recycle.index', compact('items', 'tab', 'counts'));
    }

    protected function find(string $tab, int $id)
    {
        abort_unless(array_key_exists($tab, self::MODELS), 404);

        return (self::MODELS[$tab])::onlyTrashed()->findOrFail($id);
    }

    public function restore(string $tab, int $id, InvoiceService $invoices, CashService $cash)
    {
        $m = $this->find($tab, $id);
        DB::transaction(function () use ($m, $invoices, $cash) {
            if ($m instanceof Invoice) {
                $invoices->restore($m); // re-applies stock, due and cash
            } elseif ($m instanceof Expense) {
                $m->restore();
                app(ExpenseController::class)->toCash($m->fresh('category'), $cash);
            } else {
                $m->restore();
            }
        });

        return back()->with('success', __('ফিরিয়ে আনা হয়েছে।'));
    }

    public function destroy(string $tab, int $id)
    {
        abort_unless(can_do('recycle_bin.delete'), 403);
        $m = $this->find($tab, $id);
        if ($m instanceof Product && \App\Models\InvoiceItem::where('product_id', $m->id)->exists()) {
            return back()->with('error', __('এই পণ্যের ইনভয়েস আছে, তাই স্থায়ীভাবে মোছা যাবে না।'));
        }
        $m->forceDelete();

        return back()->with('success', __('স্থায়ীভাবে মুছে ফেলা হয়েছে।'));
    }
}
