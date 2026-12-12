<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopNotification;
use App\Support\Tenant;
use Illuminate\Support\Facades\Cache;

/** Creates low-stock, expiry and due-reminder notifications. Run daily by the scheduler and lazily from the panel. */
class NotificationService
{
    public function scan(Shop $shop): void
    {
        Tenant::as($shop, function () use ($shop) {
            $day = now()->toDateString();
            foreach (Product::lowStock()->limit(50)->get() as $p) {
                ShopNotification::notify($shop->id, 'low_stock', __('কম স্টক').': '.$p->name, __('স্টক আছে').' '.qty($p->stock).' '.$p->unit,
                    route('stock.index', ['tab' => 'low']), 'low-'.$p->id.'-'.$day);
            }
            foreach (Product::whereNotNull('expiry_date')->where('stock', '>', 0)->whereDate('expiry_date', '<=', now()->addDays(30))->limit(50)->get() as $p) {
                $expired = $p->expiry_date->isPast();
                ShopNotification::notify($shop->id, 'expiry', ($expired ? __('মেয়াদ শেষ') : __('মেয়াদ শেষ হবে')).': '.$p->name, bdate($p->expiry_date, false),
                    route('expiry.index'), 'exp-'.$p->id.'-'.($expired ? 'x' : 's'));
            }
            $due = Contact::where('type', 'customer')->where('balance', '>', 0);
            if (($n = (clone $due)->count()) > 0) {
                ShopNotification::notify($shop->id, 'due', __(':n জন কাস্টমারের কাছে বাকি :amount', ['n' => num($n), 'amount' => taka((clone $due)->sum('balance'))]),
                    __('তাগাদা পাঠাতে বাকির খাতা দেখুন'), route('duebook.index'), 'due-'.now()->format('Y-W'));
            }
        });
    }

    /** At most once a day per shop, so hosts without cron still get notifications. */
    public function scanIfDue(Shop $shop): void
    {
        Cache::remember('notif-scan-'.$shop->id.'-'.now()->toDateString(), 86400, function () use ($shop) {
            try {
                $this->scan($shop);
            } catch (\Throwable $e) {
                report($e);
            }

            return true;
        });
    }
}
