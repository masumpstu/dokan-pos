<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'type', 'amount', 'sms_count', 'plan_id', 'phone', 'operator', 'connection', 'payment_method', 'trx_id', 'gateway',
    'gateway_ref', 'status', 'note', 'admin_note', 'user_id', 'processed_at'])]
class Topup extends Model
{
    use BelongsToShop;

    public const TYPES = ['sms' => 'এসএমএস কেনা', 'recharge' => 'মোবাইল রিচার্জ', 'subscription' => 'প্যাকেজ রিনিউ'];

    public const STATUS = ['pending' => 'অপেক্ষমাণ', 'paid' => 'পরিশোধিত', 'approved' => 'অনুমোদিত', 'completed' => 'সম্পন্ন', 'rejected' => 'বাতিল'];

    public const OPERATORS = ['gp' => 'গ্রামীণফোন', 'robi' => 'রবি', 'airtel' => 'এয়ারটেল', 'banglalink' => 'বাংলালিংক', 'teletalk' => 'টেলিটক'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'processed_at' => 'datetime'];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shopRel()
    {
        return $this->belongsTo(Shop::class, 'shop_id');
    }

    /** Give the shop what it paid for (SMS balance or package days). Idempotent. */
    public function fulfil(): void
    {
        if (in_array($this->status, ['approved', 'completed'])) {
            return;
        }
        $shop = Shop::find($this->shop_id);
        if ($this->type === 'sms') {
            $shop->increment('sms_balance', $this->sms_count);
        } elseif ($this->type === 'subscription' && $this->plan) {
            $start = $shop->plan_expires_at && $shop->plan_expires_at->isFuture() ? $shop->plan_expires_at : now();
            $shop->update(['plan_id' => $this->plan_id, 'plan_expires_at' => $start->copy()->addDays($this->plan->duration_days),
                'sms_balance' => $shop->sms_balance + (int) $this->plan->free_sms]);
        }
        $this->update(['status' => $this->type === 'recharge' ? 'paid' : 'approved', 'processed_at' => now()]);
        ShopNotification::notify($shop->id, 'payment', __(self::TYPES[$this->type]).' — '.__('সম্পন্ন'), taka($this->amount), null, 'topup-'.$this->id);
    }
}
