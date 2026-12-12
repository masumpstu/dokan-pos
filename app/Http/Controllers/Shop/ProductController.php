<?php

namespace App\Http\Controllers\Shop;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Imports\ProductsImport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Services\PdfService;
use App\Services\StockService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Picqer\Barcode\BarcodeGeneratorSVG;

class ProductController extends Controller
{
    protected function query(Request $request)
    {
        $q = Product::with('category')->search($request->q);
        if ($request->filled('category')) {
            $q->where(fn ($w) => $w->where('category_id', $request->category)->orWhere('subcategory_id', $request->category));
        }
        match ($request->stock) {
            'low' => $q->lowStock(), 'out' => $q->where('stock', '<=', 0), 'online' => $q->where('is_online', true), default => null,
        };
        [$col, $dir] = match ($request->sort) {
            'name' => ['name', 'asc'], 'stock' => ['stock', 'asc'], 'stock_desc' => ['stock', 'desc'], 'price' => ['sale_price', 'asc'],
            'price_desc' => ['sale_price', 'desc'], 'oldest' => ['id', 'asc'], default => ['id', 'desc'],
        };

        return $q->orderBy($col, $dir);
    }

    public function index(Request $request)
    {
        $products = $this->query($request)->paginate(20)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $totals = Product::selectRaw('count(*) c, sum(stock * purchase_price) v')->first();
        $low = Product::lowStock()->count();

        return view('products.index', compact('products', 'categories', 'totals', 'low'));
    }

    public function create()
    {
        return view('products.form', $this->formData(new Product(['unit' => 'পিস', 'track_stock' => true, 'is_active' => true])));
    }

    public function edit(Product $product)
    {
        return view('products.form', $this->formData($product->load('variants')));
    }

    protected function formData(Product $product): array
    {
        $units = Unit::pluck('name')->merge(config('dokan.units'))->unique()->values();

        return ['product' => $product, 'categories' => Category::whereNull('parent_id')->with('children')->orderBy('name')->get(), 'units' => $units];
    }

    protected function validated(Request $request, ?Product $product = null): array
    {
        foreach (['purchase_price', 'sale_price', 'wholesale_price', 'online_price', 'opening_stock', 'low_stock_alert'] as $f) {
            if ($request->has($f)) {
                $request->merge([$f => toEn($request->input($f))]);
            }
        }

        return $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('shop_id', Tenant::id())],
            'subcategory_id' => ['nullable', Rule::exists('categories', 'id')->where('shop_id', Tenant::id())],
            'unit' => 'required|string|max:30',
            'barcode' => ['nullable', 'string', 'max:60', Rule::unique('products')->where('shop_id', Tenant::id())->ignore($product?->id)],
            'sku' => 'nullable|string|max:60',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'online_price' => 'nullable|numeric|min:0',
            'opening_stock' => 'nullable|numeric|min:0',
            'low_stock_alert' => 'nullable|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'warranty_days' => 'nullable|integer|min:0|max:3650',
            'vat_percent' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string|max:5000',
            'image' => 'nullable|image|max:3072',
            'track_stock' => 'nullable|boolean',
            'is_online' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'variants' => 'nullable|array',
            'variants.*.id' => 'nullable|integer',
            'variants.*.name' => 'required_with:variants|string|max:100',
            'variants.*.barcode' => 'nullable|string|max:60',
            'variants.*.purchase_price' => 'nullable|numeric|min:0',
            'variants.*.sale_price' => 'nullable|numeric|min:0',
            'variants.*.stock' => 'nullable|numeric|min:0',
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $plan = Tenant::shop()->plan;
        if ($plan && $plan->max_products && Product::count() >= $plan->max_products) {
            return back()->withInput()->with('error', __('আপনার প্যাকেজে আর পণ্য যোগ করা যাবে না। প্যাকেজ আপগ্রেড করুন।'));
        }
        $data = $this->validated($request);
        $product = DB::transaction(function () use ($request, $data, $stock) {
            $p = Product::create($this->fill($request, $data));
            if (! $p->barcode) {
                $p->update(['barcode' => $this->autoBarcode($p)]);
            }
            $this->saveVariants($p, $data['variants'] ?? [], $stock, true);
            if (! $p->has_variants && ($data['opening_stock'] ?? 0) > 0) {
                $stock->move($p, (float) $data['opening_stock'], 'opening', $p, __('শুরুর স্টক'), (float) $p->purchase_price);
            }

            return $p;
        });

        if ($request->expectsJson()) {
            return response()->json($product->fresh());
        }

        return redirect($request->input('next') === 'new' ? route('products.create') : route('products.index'))->with('success', __('পণ্য যোগ হয়েছে।'));
    }

    public function update(Request $request, Product $product, StockService $stock)
    {
        $data = $this->validated($request, $product);
        DB::transaction(function () use ($request, $data, $product, $stock) {
            $product->update($this->fill($request, $data, $product));
            $this->saveVariants($product, $data['variants'] ?? [], $stock, false);
        });

        return redirect()->route('products.index')->with('success', __('পণ্য আপডেট হয়েছে।'));
    }

    protected function fill(Request $request, array $data, ?Product $p = null): array
    {
        $out = collect($data)->except(['image', 'variants', 'opening_stock'])->all();
        foreach (['track_stock', 'is_online', 'is_featured'] as $b) {
            $out[$b] = $request->boolean($b);
        }
        $out['has_variants'] = ! empty($data['variants']);
        $out['low_stock_alert'] = $data['low_stock_alert'] ?? 0;
        $out['warranty_days'] = $data['warranty_days'] ?? 0;
        $out['vat_percent'] = $data['vat_percent'] ?? 0;
        if ($request->hasFile('image')) {
            $out['image'] = store_upload($request->file('image'), 'products');
        }

        return $out;
    }

    protected function saveVariants(Product $p, array $rows, StockService $stock, bool $isNew): void
    {
        $keep = [];
        foreach ($rows as $row) {
            $v = ! empty($row['id']) ? $p->variants()->find($row['id']) : null;
            $attrs = ['name' => $row['name'], 'barcode' => $row['barcode'] ?? null,
                'purchase_price' => $row['purchase_price'] ?? $p->purchase_price, 'sale_price' => $row['sale_price'] ?? $p->sale_price];
            if ($v) {
                $v->update($attrs);
            } else {
                $v = $p->variants()->create($attrs + ['stock' => 0]);
                if (($row['stock'] ?? 0) > 0) {
                    $stock->move($p, (float) $row['stock'], 'opening', $p, __('শুরুর স্টক').' — '.$v->name, (float) $v->purchase_price, $v->id);
                }
            }
            $keep[] = $v->id;
        }
        if (! $isNew) {
            $p->variants()->whereNotIn('id', $keep)->delete();
            if ($p->has_variants) {
                $p->update(['stock' => $p->variants()->sum('stock')]);
            }
        }
    }

    protected function autoBarcode(Product $p): string
    {
        // EAN-13 style internal code: 2 + shop(4) + product(6) + check digit
        $base = '2'.str_pad((string) ($p->shop_id % 10000), 4, '0', STR_PAD_LEFT).str_pad((string) ($p->id % 1000000), 7, '0', STR_PAD_LEFT);
        $sum = 0;
        foreach (str_split($base) as $i => $d) {
            $sum += (int) $d * ($i % 2 ? 3 : 1);
        }

        return $base.((10 - $sum % 10) % 10);
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return back()->with('success', __('পণ্য রিসাইকেল বিনে পাঠানো হয়েছে।'));
    }

    public function export(Request $request)
    {
        $rows = $this->query($request)->get()->map(fn ($p) => [$p->name, $p->category?->name, $p->unit, (float) $p->purchase_price,
            (float) $p->sale_price, (float) $p->wholesale_price, (float) $p->stock, (float) $p->low_stock_alert, $p->barcode,
            $p->expiry_date?->toDateString(), $p->warranty_days])->all();

        return Excel::download(new ArrayExport($rows, ['name', 'category', 'unit', 'purchase_price', 'sale_price', 'wholesale_price',
            'stock', 'low_stock_alert', 'barcode', 'expiry_date', 'warranty_days'], 'Products'), 'products-'.now()->format('Ymd').'.xlsx');
    }

    public function template()
    {
        return Excel::download(new ArrayExport([['চাল মিনিকেট', 'চাল', 'কেজি', 62, 70, 66, 100, 10, '', '', 0]], ['name', 'category', 'unit',
            'purchase_price', 'sale_price', 'wholesale_price', 'stock', 'low_stock_alert', 'barcode', 'expiry_date', 'warranty_days'], 'Products'), 'product-import-template.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:5120']);
        $imp = new ProductsImport;
        Excel::import($imp, $request->file('file'));

        return back()->with('success', __(':c টি নতুন, :u টি আপডেট হয়েছে।', ['c' => num($imp->created), 'u' => num($imp->updated)]));
    }

    public function pdf(Request $request, PdfService $pdf)
    {
        return $pdf->download('pdf.products', ['products' => $this->query($request)->get()], 'products.pdf', 'A4', 'L');
    }

    public function barcodes(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));
        $products = $ids ? Product::with('variants')->whereIn('id', $ids)->get() : $this->query($request)->with('variants')->limit(200)->get();
        $gen = new BarcodeGeneratorSVG;
        $copies = max(1, min(100, (int) $request->input('copies', 1)));
        $labels = [];
        foreach ($products as $p) {
            $items = $p->has_variants && $p->variants->count() ? $p->variants->map(fn ($v) => [$p->name.' - '.$v->name, $v->barcode ?: $p->barcode, $v->sale_price]) : collect([[$p->name, $p->barcode, $p->sale_price]]);
            foreach ($items as [$name, $code, $price]) {
                if (! $code) {
                    continue;
                }
                $svg = $gen->getBarcode($code, $gen::TYPE_CODE_128, 1.4, 38);
                for ($i = 0; $i < $copies; $i++) {
                    $labels[] = compact('name', 'code', 'price', 'svg');
                }
            }
        }

        return view('products.barcodes', compact('labels'));
    }

    /** JSON search used by POS / purchase screens */
    public function search(Request $request)
    {
        $q = Product::with('variants')->where('is_active', true)->search($request->q);
        if ($request->filled('category')) {
            $q->where(fn ($w) => $w->where('category_id', $request->category)->orWhere('subcategory_id', $request->category));
        }
        $products = $q->orderBy('name')->limit((int) $request->input('limit', 60))->get();

        return response()->json($products->map(fn ($p) => static::posJson($p)));
    }

    public static function posJson(Product $p): array
    {
        return [
            'id' => $p->id, 'name' => $p->name, 'unit' => $p->unit, 'barcode' => $p->barcode, 'image' => $p->imageUrl(),
            'sale_price' => (float) $p->sale_price, 'purchase_price' => (float) $p->purchase_price,
            'wholesale_price' => (float) ($p->wholesale_price ?: $p->sale_price), 'stock' => (float) $p->stock,
            'track_stock' => $p->track_stock, 'vat' => (float) $p->vat_percent, 'category_id' => $p->category_id,
            'warranty_days' => $p->warranty_days,
            'variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'barcode' => $v->barcode,
                'sale_price' => (float) $v->sale_price, 'purchase_price' => (float) $v->purchase_price, 'stock' => (float) $v->stock])->values(),
        ];
    }
}
