<?php

namespace App\Imports;

use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Columns (first row): name, category, unit, purchase_price, sale_price, wholesale_price, stock, low_stock_alert, barcode, expiry_date, warranty_days
 * Existing products (same barcode, else same name) are updated; their stock is not overwritten.
 */
class ProductsImport implements ToCollection, WithHeadingRow
{
    public int $created = 0;

    public int $updated = 0;

    public function collection(Collection $rows)
    {
        $stock = app(StockService::class);
        foreach ($rows as $r) {
            $name = trim((string) ($r['name'] ?? $r['nam'] ?? ''));
            if ($name === '') {
                continue;
            }
            $cat = null;
            if ($cn = trim((string) ($r['category'] ?? ''))) {
                $cat = Category::firstOrCreate(['name' => $cn, 'parent_id' => null]);
            }
            $barcode = trim((string) ($r['barcode'] ?? '')) ?: null;
            $p = ($barcode ? Product::where('barcode', $barcode)->first() : null) ?? Product::where('name', $name)->first();
            $data = array_filter([
                'name' => $name, 'category_id' => $cat?->id, 'unit' => $r['unit'] ?? null,
                'purchase_price' => is_numeric($r['purchase_price'] ?? null) ? $r['purchase_price'] : null,
                'sale_price' => is_numeric($r['sale_price'] ?? null) ? $r['sale_price'] : null,
                'wholesale_price' => is_numeric($r['wholesale_price'] ?? null) ? $r['wholesale_price'] : null,
                'low_stock_alert' => is_numeric($r['low_stock_alert'] ?? null) ? $r['low_stock_alert'] : null,
                'barcode' => $barcode, 'warranty_days' => is_numeric($r['warranty_days'] ?? null) ? (int) $r['warranty_days'] : null,
                'expiry_date' => ! empty($r['expiry_date']) ? $this->date($r['expiry_date']) : null,
            ], fn ($v) => $v !== null && $v !== '');
            if ($p) {
                $p->update($data);
                $this->updated++;
            } else {
                $p = Product::create($data + ['unit' => 'পিস']);
                if (is_numeric($r['stock'] ?? null) && $r['stock'] > 0) {
                    $stock->move($p, (float) $r['stock'], 'opening', $p, __('এক্সেল ইমপোর্ট'));
                }
                $this->created++;
            }
        }
    }

    protected function date($v): ?string
    {
        try {
            return is_numeric($v) ? \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($v)->format('Y-m-d') : \Carbon\Carbon::parse($v)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
