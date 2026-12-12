<?php

namespace App\Http\Controllers\Shop;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $q = Product::with('category')->where('track_stock', true)->search($request->q);
        if ($request->filled('category')) {
            $q->where('category_id', $request->category);
        }
        if ($request->tab === 'low') {
            $q->lowStock();
        } elseif ($request->tab === 'out') {
            $q->where('stock', '<=', 0);
        }
        if ($request->export) {
            $rows = $q->orderBy('name')->get()->map(fn ($p) => [$p->name, $p->category?->name, (float) $p->stock, $p->unit, (float) $p->purchase_price, $p->stockValue()])->all();

            return Excel::download(new ArrayExport($rows, [__('পণ্য'), __('ক্যাটাগরি'), __('স্টক'), __('একক'), __('ক্রয় মূল্য'), __('মোট মূল্য')], 'Stock'), 'stock.xlsx');
        }
        $products = $q->orderBy('name')->paginate(25)->withQueryString();
        $summary = Product::where('track_stock', true)->selectRaw('count(*) c, sum(stock) q, sum(stock*purchase_price) v, sum(stock*sale_price) sv')->first();
        $lowCount = Product::lowStock()->count();
        $categories = Category::orderBy('name')->get();

        return view('stock.index', compact('products', 'summary', 'lowCount', 'categories'));
    }

    public function history(Request $request)
    {
        $q = StockMovement::with(['product', 'variant', 'user'])->latest('id');
        if ($request->filled('product')) {
            $q->where('product_id', $request->product);
        }
        if ($request->filled('type')) {
            $q->where('type', $request->type);
        }
        if ($request->filled('from')) {
            $q->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $q->whereDate('created_at', '<=', $request->to);
        }
        $moves = $q->paginate(30)->withQueryString();
        $product = $request->filled('product') ? Product::withTrashed()->find($request->product) : null;

        return view('stock.history', compact('moves', 'product'));
    }

    public function adjust(Request $request, StockService $stock)
    {
        $request->merge(['qty' => toEn($request->qty)]);
        $data = $request->validate([
            'product_id' => 'required|integer', 'variant_id' => 'nullable|integer', 'direction' => 'required|in:in,out,set',
            'qty' => 'required|numeric|min:0', 'reason' => 'required|string|max:200', 'type' => 'nullable|in:adjust_in,adjust_out,damage',
        ]);
        $p = Product::findOrFail($data['product_id']);
        $data['variant_id'] ??= null;
        $current = $data['variant_id'] ? (float) $p->variants()->findOrFail($data['variant_id'])->stock : (float) $p->stock;
        $qty = match ($data['direction']) {
            'in' => (float) $data['qty'], 'out' => -(float) $data['qty'], 'set' => (float) $data['qty'] - $current,
        };
        $type = $data['type'] ?? ($qty >= 0 ? 'adjust_in' : 'adjust_out');
        $stock->move($p, $qty, $type, null, $data['reason'], null, $data['variant_id'] ?: null);

        return back()->with('success', __('স্টক আপডেট হয়েছে।'));
    }
}
