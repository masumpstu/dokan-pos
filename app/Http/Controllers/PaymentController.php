<?php

namespace App\Http\Controllers;

use App\Models\GatewayPayment;
use App\Models\OnlineOrder;
use App\Models\Topup;
use App\Payments\GatewayManager;
use App\Support\Tenant;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(protected GatewayManager $gateway) {}

    /** Shop panel: pay a pending top-up / package renewal online */
    public function pay(Topup $topup)
    {
        abort_unless($topup->status === 'pending', 404);
        try {
            return redirect()->away($this->gateway->start($topup)->checkout_url);
        } catch (\Throwable $e) {
            return redirect()->route($topup->type === 'subscription' ? 'billing.index' : 'topup.index')->with('error', $e->getMessage());
        }
    }

    /** Storefront: pay an order online */
    public function order(int $orderId)
    {
        $o = OnlineOrder::withoutGlobalScopes()->with('shop')->findOrFail($orderId);
        abort_unless($o->payment_status !== 'paid' && ! in_array($o->status, ['cancelled', 'returned']), 404);
        Tenant::set($o->shop);
        try {
            return redirect()->away($this->gateway->start($o)->checkout_url);
        } catch (\Throwable $e) {
            return redirect($o->shop->storeUrl().'/order/'.$o->number)->with('error', $e->getMessage());
        }
    }

    /** Customer returns from the gateway: check the real status, then send them back. */
    public function return(Request $request, string $reference)
    {
        $p = GatewayPayment::where('reference', $reference)->firstOrFail();
        $status = $request->boolean('cancel') ? $p->status : $this->gateway->verify($p);
        $payable = $p->payable_type === 'online_order' ? OnlineOrder::withoutGlobalScopes()->with('shop')->find($p->payable_id) : null;
        $msg = $status === 'paid' ? __('পেমেন্ট সফল হয়েছে।') : ($request->boolean('cancel') ? __('পেমেন্ট বাতিল করা হয়েছে।') : __('পেমেন্ট এখনো নিশ্চিত হয়নি। কিছুক্ষণ পরে আবার দেখুন।'));
        if ($payable) {
            return redirect($payable->shop->storeUrl().'/order/'.$payable->number)->with($status === 'paid' ? 'success' : 'error', $msg);
        }
        $t = Topup::withoutGlobalScopes()->find($p->payable_id);

        return redirect()->route($t?->type === 'subscription' ? 'billing.index' : 'topup.index')->with($status === 'paid' ? 'success' : 'error', $msg);
    }

    public function webhook(Request $request, string $reference)
    {
        $p = GatewayPayment::where('reference', $reference)->first()
            ?? GatewayPayment::where('reference', $request->input('data.reference', $request->input('reference')))->first();
        abort_unless($p, 404);

        return $this->gateway->webhook($request, $p) ? response()->json(['ok' => true]) : response()->json(['ok' => false, 'error' => 'invalid signature'], 400);
    }
}
