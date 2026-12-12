<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates sales, purchases, quick sales and returns. Side effects (stock, due book, cashbox) are applied by apply()
 * and undone by reverse(), so editing = reverse + save + apply, deleting = reverse + soft delete, restoring = apply.
 */
class InvoiceService
{
    public function __construct(protected StockService $stock, protected DueService $due, protected CashService $cash) {}

    public function nextNumber(string $type): string
    {
        $prefix = match ($type) {
            'purchase' => Settings::get('purchase_prefix', 'PUR-'), 'quick_sale' => 'QS-', 'sale_return' => 'SR-', 'purchase_return' => 'PR-',
            default => Settings::get('invoice_prefix', 'INV-'),
        };
        $n = Invoice::withTrashed()->where('type', $type)->count() + 1;
        do {
            $num = $prefix.str_pad((string) $n++, 5, '0', STR_PAD_LEFT);
        } while (Invoice::withTrashed()->where('number', $num)->exists());

        return $num;
    }

    /**
     * $data: type, items[{product_id, variant_id?, qty, unit_price, discount?, serial?, new_sale_price?}], contact_id?, customer_name?,
     *        customer_phone?, discount_type, discount_value, vat_percent, shipping, payment_type (cash|due|partial|bkash|nagad|card), paid,
     *        payment_ref, invoice_date, note, price_tier, client_uuid, amount (quick sale)
     */
    public function save(array $data, ?Invoice $invoice = null): Invoice
    {
        return DB::transaction(function () use ($data, $invoice) {
            $type = $invoice?->type ?? $data['type'];
            if (! empty($data['client_uuid']) && ! $invoice && ($dup = Invoice::where('client_uuid', $data['client_uuid'])->first())) {
                return $dup; // offline sync sent the same sale twice
            }
            if ($invoice) { // undo the old version first so its stock is available again
                $this->reverse($invoice);
                $invoice->items()->delete();
            }
            $items = $this->resolveItems($data['items'] ?? [], $type);
            if ($type !== 'quick_sale' && ! $items) {
                throw ValidationException::withMessages(['items' => __('কার্টে অন্তত একটি পণ্য দিন।')]);
            }
            $calc = InvoiceCalculator::calculate(array_map(fn ($i) => ['qty' => $i['qty'], 'unit_price' => $i['unit_price'], 'discount' => $i['discount'], 'vat_percent' => $i['vat_percent']], $items), [
                'discount_type' => $data['discount_type'] ?? 'amount', 'discount_value' => $data['discount_value'] ?? 0,
                'vat_percent' => $data['vat_percent'] ?? 0, 'shipping' => $data['shipping'] ?? 0,
                'payment_type' => $data['payment_type'] ?? 'cash', 'paid' => $data['paid'] ?? 0,
            ] + ($type === 'quick_sale' ? ['amount' => $data['amount'] ?? 0] : []));

            $contact = ! empty($data['contact_id']) ? Contact::findOrFail($data['contact_id']) : null;
            if (! $contact && ! empty($data['customer_name']) && ! empty($data['save_contact'])) {
                $contact = Contact::create(['type' => $type === 'purchase' ? 'supplier' : 'customer', 'name' => $data['customer_name'], 'phone' => $data['customer_phone'] ?? null]);
            }
            if ($calc['due'] > 0 && ! $contact) {
                throw ValidationException::withMessages(['contact_id' => $type === 'purchase' ? __('বাকিতে কিনতে সাপ্লায়ার বাছাই করুন।') : __('বাকিতে বিক্রি করতে কাস্টমার বাছাই করুন।')]);
            }

            $method = in_array($data['payment_type'] ?? 'cash', ['bkash', 'nagad', 'rocket', 'card', 'bank', 'online']) ? $data['payment_type'] : 'cash';
            $attrs = [
                'type' => $type, 'contact_id' => $contact?->id, 'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => isset($data['customer_phone']) ? Sms\SmsService::normalize($data['customer_phone']) : null,
                'invoice_date' => $data['invoice_date'] ?? ($invoice?->invoice_date ?? now()),
                'subtotal' => $calc['subtotal'], 'item_discount' => $calc['item_discount'], 'discount_type' => $calc['discount_type'],
                'discount_value' => $calc['discount_value'], 'discount' => $calc['discount'], 'vat_percent' => $calc['vat_percent'],
                'vat' => $calc['vat'], 'shipping' => $calc['shipping'], 'total' => $calc['total'], 'paid' => $calc['paid'], 'due' => $calc['due'],
                'payment_method' => $method, 'payment_ref' => $data['payment_ref'] ?? null, 'price_tier' => $data['price_tier'] ?? 'retail',
                'note' => $data['note'] ?? null, 'source' => $data['source'] ?? ($invoice?->source ?? 'pos'),
                'cost_total' => $type === 'quick_sale' ? InvoiceCalculator::r($data['cost'] ?? 0) : InvoiceCalculator::r(array_sum(array_map(fn ($i) => $i['qty'] * $i['unit_cost'], $items))),
            ];
            if ($invoice) {
                $invoice->update($attrs);
            } else {
                $invoice = Invoice::create($attrs + ['number' => $this->nextNumber($type), 'client_uuid' => $data['client_uuid'] ?? null,
                    'user_id' => auth()->id(), 'return_of_id' => $data['return_of_id'] ?? null]);
            }
            foreach ($items as $k => $it) {
                $line = $calc['lines'][$k];
                $invoice->items()->create([
                    'product_id' => $it['product_id'], 'variant_id' => $it['variant_id'], 'name' => $it['name'], 'unit' => $it['unit'],
                    'qty' => $it['qty'], 'unit_price' => $it['unit_price'], 'unit_cost' => $it['unit_cost'], 'discount' => $line['discount'],
                    'vat_percent' => $it['vat_percent'], 'vat' => $line['vat'], 'total' => $line['total'], 'serial' => $it['serial'],
                    'new_sale_price' => $it['new_sale_price'],
                    'warranty_until' => $type === 'sale' && $it['warranty_days'] > 0 ? $invoice->invoice_date->copy()->addDays($it['warranty_days']) : null,
                ]);
            }
            $this->apply($invoice->fresh(['items', 'contact']), $data['payment_type'] ?? 'cash');

            return $invoice->fresh(['items', 'contact']);
        });
    }

    /** Normalises cart lines and checks stock. */
    protected function resolveItems(array $rows, string $type): array
    {
        $out = [];
        $allowNegative = Settings::get('allow_negative_stock') === '1';
        $need = [];
        foreach ($rows as $row) {
            $qty = (float) toEn($row['qty'] ?? 0);
            if ($qty <= 0 || empty($row['product_id'])) {
                continue;
            }
            $p = Product::findOrFail($row['product_id']);
            $v = ! empty($row['variant_id']) ? ProductVariant::where('product_id', $p->id)->findOrFail($row['variant_id']) : null;
            $price = isset($row['unit_price']) && $row['unit_price'] !== '' ? (float) toEn($row['unit_price'])
                : (float) ($type === 'purchase' ? ($v?->purchase_price ?? $p->purchase_price) : ($v?->sale_price ?? $p->sale_price));
            $out[] = [
                'product_id' => $p->id, 'variant_id' => $v?->id, 'name' => $p->name.($v ? ' - '.$v->name : ''), 'unit' => $p->unit,
                'qty' => $qty, 'unit_price' => $price, 'discount' => (float) toEn($row['discount'] ?? 0),
                'vat_percent' => $type === 'sale' ? (float) $p->vat_percent : 0.0,
                'unit_cost' => $type === 'purchase' ? $price : (float) ($v?->purchase_price ?: $p->purchase_price),
                'serial' => $row['serial'] ?? null, 'warranty_days' => (int) $p->warranty_days, 'track' => $p->track_stock,
                'new_sale_price' => $type === 'purchase' && isset($row['new_sale_price']) && $row['new_sale_price'] !== '' ? (float) toEn($row['new_sale_price']) : null,
            ];
            if (in_array($type, ['sale', 'purchase_return']) && $p->track_stock) {
                $key = $p->id.':'.($v?->id ?? 0);
                $need[$key] = ['qty' => ($need[$key]['qty'] ?? 0) + $qty, 'have' => (float) ($v ? $v->stock : $p->stock), 'name' => $p->name.($v ? ' - '.$v->name : '')];
            }
        }
        if (! $allowNegative) {
            foreach ($need as $n) {
                if ($n['qty'] > $n['have'] + 0.0005) {
                    throw ValidationException::withMessages(['items' => __(':name — স্টকে আছে :have, চাওয়া হয়েছে :qty', ['name' => $n['name'], 'have' => qty($n['have']), 'qty' => qty($n['qty'])])]);
                }
            }
        }

        return $out;
    }

    /** Apply stock, due-book and cashbox effects of a saved invoice. */
    public function apply(Invoice $inv, string $paymentType = 'cash'): void
    {
        $date = $inv->invoice_date;
        $label = __($inv->typeLabel()).' '.$inv->number;
        $method = $inv->payment_method;
        foreach ($inv->items as $it) {
            $p = $it->product_id ? Product::withTrashed()->find($it->product_id) : null;
            if (! $p) {
                continue;
            }
            $sign = in_array($inv->type, ['purchase', 'sale_return']) ? 1 : -1;
            $this->stock->move($p, $sign * (float) $it->qty, $inv->type === 'sale' && $inv->source === 'online' ? 'online_order' : $inv->type, $inv, $label, (float) $it->unit_cost, $it->variant_id);
            if ($inv->type === 'purchase') {
                // latest purchase price becomes the product's cost; optional new sale price
                $target = $it->variant_id ? ProductVariant::find($it->variant_id) : $p;
                $upd = ['purchase_price' => $it->unit_price] + ($it->new_sale_price ? ['sale_price' => $it->new_sale_price] : []);
                $target?->update($upd);
                if ($it->variant_id && $it->new_sale_price === null) {
                    $p->update(['purchase_price' => $it->unit_price]);
                }
            }
        }
        $c = $inv->contact;
        switch ($inv->type) {
            case 'sale':
            case 'quick_sale':
                $this->cash->record('in', (float) $inv->paid, $inv->source === 'online' ? 'online_order' : 'sale', $inv, $label, $method, $date, $c?->id);
                if ($c && $inv->due > 0) {
                    $this->due->record($c, 'sale_due', (float) $inv->due, $inv, $label, null, $date);
                }
                break;
            case 'purchase':
                $this->cash->record('out', (float) $inv->paid, 'purchase', $inv, $label, $method, $date, $c?->id);
                if ($c && $inv->due > 0) {
                    $this->due->record($c, 'purchase_due', -(float) $inv->due, $inv, $label, null, $date);
                }
                break;
            case 'sale_return': // money back to customer (paid) and/or reduce what they owe (due)
                $this->cash->record('out', (float) $inv->paid, 'sale_return', $inv, $label, $method, $date, $c?->id);
                if ($c && $inv->due > 0) {
                    $this->due->record($c, 'return', -(float) $inv->due, $inv, $label, null, $date);
                }
                break;
            case 'purchase_return':
                $this->cash->record('in', (float) $inv->paid, 'purchase_return', $inv, $label, $method, $date, $c?->id);
                if ($c && $inv->due > 0) {
                    $this->due->record($c, 'return', (float) $inv->due, $inv, $label, null, $date);
                }
                break;
        }
    }

    public function reverse(Invoice $inv): void
    {
        $this->stock->reverseFor($inv, __('ইনভয়েস এডিট/বাতিল').' '.$inv->number);
        $this->due->removeFor($inv);
        $this->cash->removeFor($inv);
    }

    public function delete(Invoice $inv): void
    {
        DB::transaction(function () use ($inv) {
            $this->reverse($inv);
            $inv->delete();
        });
    }

    public function restore(Invoice $inv): void
    {
        DB::transaction(function () use ($inv) {
            $inv->restore();
            $this->apply($inv->fresh(['items', 'contact']));
        });
    }

    /**
     * Return some items of a sale or purchase. $lines: [invoice_item_id => qty]. $refund: 'cash' (money back) or 'due' (adjust due book).
     */
    public function makeReturn(Invoice $orig, array $lines, string $refund = 'cash', ?string $note = null): Invoice
    {
        abort_unless(in_array($orig->type, ['sale', 'purchase']), 422);

        return DB::transaction(function () use ($orig, $lines, $refund, $note) {
            $items = [];
            $ratio = $orig->subtotal > 0 ? 1 - ((float) $orig->discount / (float) $orig->subtotal) : 1;
            foreach ($orig->items as $it) {
                $q = min((float) ($lines[$it->id] ?? 0), (float) $it->qty - (float) $it->returned_qty);
                if ($q <= 0) {
                    continue;
                }
                // refund at the price actually paid per unit (after line and invoice discounts)
                $unitNet = $it->qty > 0 ? ((float) $it->total / (float) $it->qty) * $ratio : 0;
                $items[] = ['product_id' => $it->product_id, 'variant_id' => $it->variant_id, 'qty' => $q, 'unit_price' => round($unitNet, 2)];
                $it->increment('returned_qty', $q);
            }
            if (! $items) {
                throw ValidationException::withMessages(['lines' => __('ফেরতের পরিমাণ দিন।')]);
            }
            $type = $orig->type === 'sale' ? 'sale_return' : 'purchase_return';
            if ($refund === 'due' && ! $orig->contact_id) {
                $refund = 'cash';
            }
            $ret = $this->save(['type' => $type, 'items' => $items, 'contact_id' => $orig->contact_id, 'customer_name' => $orig->customer_name,
                'payment_type' => $refund === 'due' ? 'due' : 'cash', 'return_of_id' => $orig->id, 'note' => $note]);
            $orig->refresh();
            $all = $orig->items->every(fn ($i) => (float) $i->returned_qty >= (float) $i->qty);
            $orig->update(['status' => $all ? 'returned' : 'partial_return']);

            return $ret;
        });
    }
}
