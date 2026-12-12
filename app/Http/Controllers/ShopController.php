<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Services\ShopService;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function create()
    {
        return view('shop.create');
    }

    public function store(Request $request, ShopService $service)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'business_type' => 'nullable|string|max:100', 'address' => 'nullable|string|max:255']);
        $shop = $service->create($request->user(), $data + ['slug' => $data['name']]);
        $request->user()->update(['current_shop_id' => $shop->id]);

        return redirect()->route('dashboard')->with('success', __('নতুন দোকান তৈরি হয়েছে।'));
    }

    public function switch(Request $request, Shop $shop)
    {
        $u = $request->user();
        abort_unless($u->is_super_admin || $u->shops->contains('id', $shop->id), 403);
        $u->update(['current_shop_id' => $shop->id]);

        return redirect()->route('dashboard');
    }

    public function profile()
    {
        return view('shop.profile');
    }

    public function updateProfile(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|unique:users,email,'.$u->id,
            'password' => 'nullable|string|min:6|confirmed',
        ]);
        $u->name = $data['name'];
        $u->email = $data['email'] ?? null;
        if (! empty($data['password'])) {
            $u->password = $data['password'];
        }
        $u->save();

        return back()->with('success', __('প্রোফাইল আপডেট হয়েছে।'));
    }
}
