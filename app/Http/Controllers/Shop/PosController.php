<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Sell (POS), Buy (purchase) and Quick Sell screens. Sell and Buy share one Alpine component (resources/js/pos.js). */
class PosController extends Controller
{
    public function sell(Request $request)
    {
        return $this->screen('sale');
    }

    public function buy()
    {
        return $this->screen('purchase');
    }

    public function edit(Invoice $invoice)
    {
        abort_unless(in_array($invoice->type, ['sale', 'purchase']), 404);
        abort_unless(can_do(($invoice->type === 'sale' ? 'sales' : 'purchases').'.edit'), 403);

        return $this->screen($invoice->type, $invoice->load('items', 'contact'));
    }

    protected function screen(string $mode, ?Invoice $invoice = null)
    {
        $categories = Category::whereNull('parent_id')->orderBy('sort')->orderBy('name')->get(['id', 'name']);
        $products = Product::with('variants')->where('is_active', true)->orderBy('name')->limit(800)->get()->map(fn ($p) => ProductController::posJson($p));
        $edit = $invoice ? [
            'id' => $invoice->id, 'number' => $invoice->number,
            'contact' => $invoice->contact ? ['id' => $invoice->contact->id, 'name' => $invoice->contact->name, 'phone' => $invoice->contact->phone, 'balance' => (float) $invoice->contact->balance] : null,
            'items' => $invoice->items->map(fn ($i) => ['product_id' => $i->product_id, 'variant_id' => $i->variant_id, 'name' => $i->name, 'unit' => $i->unit,
                'qty' => (float) $i->qty, 'unit_price' => (float) $i->unit_price, 'discount' => (float) $i->discount, 'vat' => (float) $i->vat_percent,
                'stock' => 999999, 'track_stock' => false, 'new_sale_price' => $i->new_sale_price ? (float) $i->new_sale_price : null]),
            'discount_type' => $invoice->discount_type, 'discount_value' => (float) $invoice->discount_value, 'vat_percent' => (float) $invoice->vat_percent,
            'shipping' => (float) $invoice->shipping, 'paid' => (float) $invoice->paid, 'payment_method' => $invoice->payment_method,
            'payment_type' => $invoice->due > 0 ? ($invoice->paid > 0 ? 'partial' : 'due') : $invoice->payment_method,
            'payment_ref' => $invoice->payment_ref, 'note' => $invoice->note, 'invoice_date' => $invoice->invoice_date->format('Y-m-d\TH:i'),
            'customer_name' => $invoice->customer_name, 'customer_phone' => $invoice->customer_phone,
        ] : null;

        return view('pos.index', compact('mode', 'categories', 'products', 'edit'));
    }

    protected function rules(): array
    {
        return [
            'items' => 'array',
            'items.*.product_id' => 'required|integer',
            'items.*.variant_id' => 'nullable|integer',
            'items.*.qty' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.new_sale_price' => 'nullable|numeric|min:0',
            'items.*.serial' => 'nullable|string|max:100',
            'contact_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:150',
            'customer_phone' => 'nullable|string|max:20',
            'save_contact' => 'nullable|boolean',
            'discount_type' => 'nullable|in:amount,percent',
            'discount_value' => 'nullable|numeric|min:0',
            'vat_percent' => 'nullable|numeric|min:0|max:100',
            'shipping' => 'nullable|numeric|min:0',
            'payment_type' => ['required', Rule::in(['cash', 'due', 'partial', 'bkash', 'nagad', 'rocket', 'card', 'bank'])],
            'paid' => 'nullable|numeric|min:0',
            'payment_ref' => 'nullable|string|max:100',
            'invoice_date' => 'nullable|date',
            'note' => 'nullable|string|max:1000',
            'price_tier' => 'nullable|in:retail,wholesale',
            'client_uuid' => 'nullable|string|max:40',
            'amount' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
        ];
    }

    public function store(Request $request, InvoiceService $service)
    {
        $type = $request->input('type', 'sale');
        abort_unless(in_array($type, ['sale', 'purchase', 'quick_sale']), 422);
        abort_unless(can_do(($type === 'purchase' ? 'purchases' : 'sales').'.add'), 403);
        $this->normalizeDigits($request);
        $data = $request->validate($this->rules()) + ['type' => $type];
        if ($request->boolean('offline')) {
            $data['source'] = 'sync';
        }
        if ($type === 'quick_sale') {
            $data['source'] = 'quick';
        }
        $inv = $service->save($data);

        return $this->respond($request, $inv, __('সেভ হয়েছে।'));
    }

    public function update(Request $request, Invoice $invoice, InvoiceService $service)
    {
        abort_unless(can_do(($invoice->type === 'purchase' ? 'purchases' : 'sales').'.edit'), 403);
        $this->normalizeDigits($request);
        $inv = $service->save($request->validate($this->rules()), $invoice);

        return $this->respond($request, $inv, __('ইনভয়েস আপডেট হয়েছে।'));
    }

    protected function normalizeDigits(Request $request): void
    {
        foreach (['amount', 'paid', 'cost', 'discount_value', 'vat_percent', 'shipping'] as $f) {
            if ($request->has($f) && $request->input($f) !== null) {
                $request->merge([$f => toEn((string) $request->input($f))]);
            }
        }
    }

    protected function respond(Request $request, Invoice $inv, string $msg)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $inv->id, 'number' => $inv->number, 'total' => (float) $inv->total,
                'due' => (float) $inv->due, 'url' => route('invoices.show', $inv), 'print' => route('invoices.print', $inv)]);
        }

        return redirect()->route('invoices.show', $inv)->with('success', $msg);
    }

    public function quick()
    {
        $recent = Invoice::with('contact')->where('type', 'quick_sale')->latest('id')->limit(10)->get();

        return view('pos.quick', compact('recent'));
    }
}
