<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\ShopNotification;
use App\Services\NotificationService;
use App\Support\Tenant;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request, NotificationService $svc)
    {
        $svc->scanIfDue(Tenant::shop());
        $items = ShopNotification::when($request->type, fn ($q) => $q->where('type', $request->type))->latest()->paginate(30)->withQueryString();

        return view('notifications.index', compact('items'));
    }

    public function open(ShopNotification $notification)
    {
        $notification->update(['read_at' => now()]);

        return redirect($notification->url ?: route('notifications.index'));
    }

    public function readAll()
    {
        ShopNotification::whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
