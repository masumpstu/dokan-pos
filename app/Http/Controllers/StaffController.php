<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Sms\SmsService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/** "Give access to new user": add staff by phone number, assign a role; manage custom roles with granular permissions. */
class StaffController extends Controller
{
    public function index()
    {
        $shop = Tenant::shop();
        $users = $shop->users()->with('roles')->get();
        $roles = Role::where('shop_id', $shop->id)->withCount('permissions')->get();

        return view('staff.index', compact('users', 'roles'));
    }

    public function store(Request $request)
    {
        $request->merge(['phone' => SmsService::normalize((string) $request->phone)]);
        $data = $request->validate([
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'name' => 'required|string|max:100',
            'role' => 'required|exists:roles,name',
            'password' => 'nullable|string|min:6',
        ]);
        $shop = Tenant::shop();
        $plan = $shop->plan;
        if ($plan && $plan->max_users && $shop->users()->count() >= $plan->max_users) {
            return back()->with('error', __('আপনার প্যাকেজে আর ইউজার যোগ করা যাবে না।'));
        }
        $password = $data['password'] ?: Str::random(8);
        $user = User::firstOrCreate(['phone' => $data['phone']], ['name' => $data['name'], 'password' => $password]);
        if ($user->shops()->where('shop_id', $shop->id)->exists()) {
            return back()->with('error', __('এই ইউজার আগে থেকেই আছে।'));
        }
        $shop->users()->attach($user->id, ['is_owner' => false]);
        $user->syncRoles([$data['role']]);
        if (! $user->current_shop_id) {
            $user->update(['current_shop_id' => $shop->id]);
        }
        $msg = $user->wasRecentlyCreated
            ? __(':shop দোকানে আপনাকে যুক্ত করা হয়েছে। লগইন: :url মোবাইল: :phone পাসওয়ার্ড: :pass', ['shop' => $shop->name, 'url' => url('/login'), 'phone' => $user->phone, 'pass' => $password])
            : __(':shop দোকানে আপনাকে যুক্ত করা হয়েছে। লগইন করুন: :url', ['shop' => $shop->name, 'url' => url('/login')]);
        app(SmsService::class)->send($user->phone, $msg, 'general', $shop);

        return back()->with('success', __('ইউজারকে অ্যাক্সেস দেওয়া হয়েছে।').($user->wasRecentlyCreated && ! $data['password'] ? ' '.__('পাসওয়ার্ড').': '.$password : ''));
    }

    public function update(Request $request, User $user)
    {
        $shop = Tenant::shop();
        abort_unless($user->shops()->where('shop_id', $shop->id)->exists(), 404);
        abort_if($user->isOwnerOf($shop), 403, __('মালিকের রোল বদলানো যাবে না।'));
        $data = $request->validate(['role' => 'required|exists:roles,name', 'is_active' => 'nullable|boolean']);
        $user->syncRoles([$data['role']]);
        $shop->users()->updateExistingPivot($user->id, ['is_active' => $request->boolean('is_active', true)]);

        return back()->with('success', __('আপডেট হয়েছে।'));
    }

    public function destroy(User $user)
    {
        $shop = Tenant::shop();
        abort_if($user->isOwnerOf($shop), 403);
        $user->syncRoles([]);
        $shop->users()->detach($user->id);
        if ($user->current_shop_id === $shop->id) {
            $user->update(['current_shop_id' => null]);
        }

        return back()->with('success', __('ইউজারের অ্যাক্সেস সরানো হয়েছে।'));
    }

    public function roleForm(?Role $role = null)
    {
        if ($role?->exists) {
            abort_unless($role->shop_id === Tenant::id(), 404);
        }

        return view('staff.role', ['role' => $role?->exists ? $role : null, 'has' => $role?->exists ? $role->permissions->pluck('name')->all() : []]);
    }

    public function roleSave(Request $request, ?Role $role = null)
    {
        $data = $request->validate(['name' => 'required|string|max:60', 'permissions' => 'array', 'permissions.*' => 'string']);
        if ($role?->exists) {
            abort_unless($role->shop_id === Tenant::id(), 404);
            abort_if($role->name === 'Owner', 403);
            $role->update(['name' => $data['name']]);
        } else {
            $role = Role::create(['name' => $data['name'], 'guard_name' => 'web', 'shop_id' => Tenant::id()]);
        }
        $role->syncPermissions(array_intersect($data['permissions'] ?? [], \App\Services\ShopService::permissionNames()));

        return redirect()->route('staff.index')->with('success', __('রোল সেভ হয়েছে।'));
    }

    public function roleDelete(Role $role)
    {
        abort_unless($role->shop_id === Tenant::id() && ! in_array($role->name, ['Owner']), 403);
        $role->delete();

        return back()->with('success', __('রোল মুছে ফেলা হয়েছে।'));
    }
}
