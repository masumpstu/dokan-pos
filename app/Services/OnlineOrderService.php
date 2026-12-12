<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\ShopNotification;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Storefront orders: place, then confirm (→ sale invoice, stock out), deliver (→ COD money in), cancel/return (→ everything reversed). */
class OnlineOrderService
{
    public function __construct(protected InvoiceService $invoices, protected DueService $due, protected CashService $cash) {}

    public function place(array $data, string $ip): OnlineOrder
    {
        return DB::transaction(function () use ($data, $ip) {
            $lines = [];
            $subtotal = 0;
            foreach ($data['items'] as $row) {
                $p = Product::where('is_online', true)->where('is_active', true)->with('variants')->find($row['product_id'] ?? 0);
                $qty = max(1, (int) ($row['qty'] ?? 1));
                if (! $p) {
                    throw ValidationException::withMessages(['items' => __('একটি পণ্য আর পাওয়া যাচ্ছে না।')]);
                }
                $v = ! empty($row['variant_id']) ? $p->variants->firstWhere('id', (int) $row['variant_id']) : null;
                if ($p->has_variants && ! $v) {
                    throw ValidationException::withMessages(['items' => $p->name.': '.__('সাইজ/রং বাছাই করুন।')]);
                }
                $stock = (float) ($v ? $v->stock : $p->stock);
                if ($p->track_stock && $stock < $qty && Settings::get('allow_negative_stock') !== '1') {
                    throw ValidationException::withMessages(['items' => $p->name.': '.__('স্টকে আছে').' '.qty($stock)]);
                }
                $price = (float) ($v ? $v->sale_price : $p->storePrice());
                $lines[] = ['product_id' => $p->id, 'variant_id' => $v?->id, 'name' => $p->name.($v ? ' - '.$v->name : ''), 'qty' => $qty, 'price' => $price, 'total' => round($price * $qty, 2)];
                $subtotal += round($price * $qty, 2);
            }
            if (! $lines) {
                throw ValidationException::withMessages(['items' => __('কার্ট খালি।')]);
            }
            $discount = 0;
            $code = null;
            if (! empty($data['promo_code'])) {
                $promo = PromoCode::whereRaw('upper(code) = ?', [strtoupper(trim($data['promo_code']))])->lockForUpdate()->first();
                $err = null;
                $discount = $promo?->discountFor($subtotal, $err);
                if ($discount === null) {
                    throw ValidationException::withMessages(['promo_code' => $promo ? $err : __('প্রোমো কোড সঠিক নয়')]);
                }
                $promo->increment('used');
                $code = $promo->code;
            }
            $delivery = (float) Settings::get($data['area'] === 'outside' ? 'store_delivery_charge_outside' : 'store_delivery_charge_inside', 0);
            $order = OnlineOrder::create([
                'number' => 'ORD-'.now()->format('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)),
                'customer_name' => $data['name'], 'phone' => Sms\SmsService::normalize($data['phone']), 'email' => $data['email'] ?? null,
                'address' => $data['address'], 'area' => $data['area'], 'note' => $data['note'] ?? null,
                'subtotal' => round($subtotal, 2), 'delivery_charge' => $delivery, 'discount' => $discount, 'promo_code' => $code,
                'total' => round($subtotal - $discount + $delivery, 2), 'payment_method' => $data['payment_method'] ?? 'cod', 'ip' => $ip,
            ]);
            foreach ($lines as $l) {
                $order->items()->create($l);
            }
            ShopNotification::notify($order->shop_id, 'online_order', __('নতুন অনলাইন অর্ডার').' '.$order->number,
                $order->customer_name.' · '.taka($order->total), route('store.orders.show', $order));

            return $order;
        });
    }

    public function setStatus(OnlineOrder $order, string $status): void
    {
        DB::transaction(function () use ($order, $status) {
            $old = $order->status;
            if (in_array($status, ['confirmed', 'processing', 'shipped', 'delivered']) && ! $order->invoice_id) {
                $this->makeInvoice($order);
            }
            if ($status === 'delivered' && $order->payment_status !== 'paid' && $order->invoice) {
                // COD collected by courier/delivery man
                $inv = $order->invoice;
                if ($inv->contact && $inv->due > 0) {
                    $this->due->record($inv->contact, 'received', -(float) $inv->due, $order, __('অনলাইন অর্ডার ডেলিভারি').' '.$order->number, 'cash');
                }
                $this->cash->record('in', (float) $inv->due, 'online_order', $order, __('COD আদায়').' '.$order->number, 'cash', null, $inv->contact_id);
                $order->payment_status = 'paid';
            }
            if (in_array($status, ['cancelled', 'returned']) && ! in_array($old, ['cancelled', 'returned'])) {
                $this->due->removeFor($order);
                $this->cash->removeFor($order);
                if ($order->invoice) {
                    $this->invoices->delete($order->invoice);
                }
                $order->invoice_id = null;
                if ($order->payment_status === 'paid' && $order->payment_method === 'cod') {
                    $order->payment_status = 'unpaid';
                }
            }
            $order->status = $status;
            $order->save();
        });
    }

    protected function makeInvoice(OnlineOrder $order): void
    {
        $contact = Contact::where('type', 'customer')->where('phone', $order->phone)->first()
            ?? Contact::create(['type' => 'customer', 'name' => $order->customer_name, 'phone' => $order->phone, 'address' => $order->address]);
        $paid = $order->payment_status === 'paid';
        $inv = $this->invoices->save([
            'type' => 'sale', 'source' => 'online', 'contact_id' => $contact->id,
            'items' => $order->items->map(fn ($i) => ['product_id' => $i->product_id, 'variant_id' => $i->variant_id, 'qty' => $i->qty, 'unit_price' => $i->price])->all(),
            'discount_type' => 'amount', 'discount_value' => (float) $order->discount, 'shipping' => (float) $order->delivery_charge,
            'payment_type' => $paid ? 'online' : 'due', 'payment_ref' => $order->payment_ref, 'note' => __('অনলাইন অর্ডার').' '.$order->number,
        ]);
        $order->invoice_id = $inv->id;
        $order->contact_id = $contact->id;
        $order->setRelation('invoice', $inv);
    }

    /** Fraud check: how this phone number has ordered here and across the platform. */
    public static function fraudCheck(string $phone): array
    {
        $phone = Sms\SmsService::normalize($phone);
        $here = OnlineOrder::where('phone', $phone)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $all = OnlineOrder::withoutGlobalScopes()->where('phone', $phone)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $score = fn ($s) => ($t = $s->sum()) ? round(100 * (($s['delivered'] ?? 0)) / max(1, ($s['delivered'] ?? 0) + ($s['cancelled'] ?? 0) + ($s['returned'] ?? 0)), 0) : null;

        return ['here' => $here, 'all' => $all, 'success_rate' => $score($all), 'shops' => OnlineOrder::withoutGlobalScopes()->where('phone', $phone)->distinct('shop_id')->count('shop_id')];
    }
}
