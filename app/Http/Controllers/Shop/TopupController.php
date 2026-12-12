<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Topup;
use App\Services\Sms\SmsService;
use App\Support\Settings;
use Illuminate\Http\Request;

/** Buy SMS balance and record mobile recharge requests. Payment: manual TrxID (admin approves) or the payment gateway (phase 10). */
class TopupController extends Controller
{
    public static function smsPackages(): array
    {
        $price = (float) Settings::platform('sms_price', 0.35);

        return collect([100, 500, 1000, 2500, 5000, 10000])->mapWithKeys(fn ($n) => [$n => round($n * $price, 0)])->all();
    }

    public function index()
    {
        $items = Topup::latest()->paginate(20);

        return view('topup.index', ['items' => $items, 'packages' => static::smsPackages(), 'gateway' => Settings::platform('payment_gateway', 'manual')]);
    }

    public function store(Request $request)
    {
        $request->merge(['phone' => $request->phone ? SmsService::normalize($request->phone) : null, 'amount' => toEn($request->amount)]);
        $data = $request->validate([
            'type' => 'required|in:sms,recharge',
            'sms_count' => 'required_if:type,sms|nullable|integer|in:'.implode(',', array_keys(static::smsPackages())),
            'phone' => 'required_if:type,recharge|nullable|regex:/^01[3-9]\d{8}$/',
            'operator' => 'required_if:type,recharge|nullable|in:'.implode(',', array_keys(Topup::OPERATORS)),
            'connection' => 'nullable|in:prepaid,postpaid',
            'amount' => 'required_if:type,recharge|nullable|numeric|min:10|max:5000',
            'payment_method' => 'nullable|in:bkash,nagad,rocket,bank,gateway',
            'trx_id' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:255',
        ]);
        $amount = $data['type'] === 'sms' ? static::smsPackages()[$data['sms_count']] : (float) $data['amount'];
        $topup = Topup::create(array_merge($data, ['amount' => $amount, 'sms_count' => $data['sms_count'] ?? 0, 'status' => 'pending',
            'gateway' => ($data['payment_method'] ?? '') === 'gateway' ? Settings::platform('payment_gateway') : 'manual', 'user_id' => auth()->id()]));
        if (($data['payment_method'] ?? '') === 'gateway' && \Illuminate\Support\Facades\Route::has('payment.pay')) {
            return redirect()->route('payment.pay', ['topup' => $topup->id]);
        }

        return back()->with('success', __('অনুরোধ জমা হয়েছে। পেমেন্ট যাচাই হলে সম্পন্ন হবে।'));
    }
}
