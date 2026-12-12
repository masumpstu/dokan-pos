<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Every stock change goes through here so product stock and the in/out log always agree. */
class StockService
{
    /** $qty: positive = stock in, negative = stock out. */
    public function move(Product $product, float $qty, string $type, ?Model $ref = null, ?string $note = null, ?float $unitCost = null, ?int $variantId = null): ?StockMovement
    {
        if (! $product->track_stock || abs($qty) < 0.0005) {
            return null;
        }

        return DB::transaction(function () use ($product, $qty, $type, $ref, $note, $unitCost, $variantId) {
            $p = Product::withTrashed()->lockForUpdate()->find($product->id);
            if ($variantId && ($v = ProductVariant::lockForUpdate()->find($variantId))) {
                $v->stock = round((float) $v->stock + $qty, 3);
                $v->save();
                $p->stock = round((float) $p->variants()->sum('stock'), 3);
            } else {
                $p->stock = round((float) $p->stock + $qty, 3);
            }
            $p->save();
            $product->stock = $p->stock;

            return StockMovement::create([
                'shop_id' => $p->shop_id, 'product_id' => $p->id, 'variant_id' => $variantId, 'type' => $type, 'qty' => $qty,
                'unit_cost' => $unitCost ?? $p->purchase_price, 'balance_after' => $p->stock,
                'reference_type' => $ref?->getMorphClass(), 'reference_id' => $ref?->getKey(), 'note' => $note, 'user_id' => auth()->id(),
            ]);
        });
    }

    /** Undo every movement made for a document (invoice edit/delete): adds opposite "void" movements. */
    public function reverseFor(Model $ref, ?string $note = null): void
    {
        $moves = StockMovement::where('reference_type', $ref->getMorphClass())->where('reference_id', $ref->getKey())
            ->where('type', '!=', 'void')->get();
        $net = [];
        foreach ($moves as $m) {
            $k = $m->product_id.':'.($m->variant_id ?: 0);
            $net[$k] = ($net[$k] ?? 0) + (float) $m->qty;
        }
        $voided = StockMovement::where('reference_type', $ref->getMorphClass())->where('reference_id', $ref->getKey())->where('type', 'void')->get();
        foreach ($voided as $m) {
            $k = $m->product_id.':'.($m->variant_id ?: 0);
            $net[$k] = ($net[$k] ?? 0) + (float) $m->qty;
        }
        foreach ($net as $k => $q) {
            if (abs($q) < 0.0005) {
                continue;
            }
            [$pid, $vid] = explode(':', $k);
            if ($p = Product::withTrashed()->find($pid)) {
                $this->move($p, -$q, 'void', $ref, $note ?? __('বাতিল/এডিট'), null, (int) $vid ?: null);
            }
        }
    }
}
