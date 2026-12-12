@extends('layouts.app')
@section('title', __('ইউজার ও রোল'))
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <h1 class="text-2xl font-bold">{{ __('ইউজার ও রোল') }}</h1>
    @if(can_do('users.add'))<a href="{{ route('roles.create') }}" class="btn btn-light">+ {{ __('নতুন রোল') }}</a>@endif
</div>
<div class="grid lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 card overflow-x-auto">
        <table class="tbl"><thead><tr><th>{{ __('নাম') }}</th><th>{{ __('মোবাইল') }}</th><th>{{ __('রোল') }}</th><th>{{ __('অবস্থা') }}</th><th></th></tr></thead><tbody>
        @foreach($users as $u)
            <tr><td class="font-semibold">{{ $u->name }}</td><td>{{ num($u->phone) }}</td>
                <td>@if($u->pivot->is_owner)<span class="badge badge-blue">{{ __('Owner') }}</span>@else
                    <form method="post" action="{{ route('staff.update', $u) }}" class="flex gap-1">@csrf @method('put')
                        <select name="role" class="input py-1 text-sm" onchange="this.form.submit()">@foreach($roles as $r)<option @selected($u->hasRole($r->name))>{{ $r->name }}</option>@endforeach</select>
                        <input type="hidden" name="is_active" value="{{ $u->pivot->is_active ? 1 : 0 }}">
                    </form>@endif</td>
                <td>{!! $u->pivot->is_active ? '<span class="badge badge-green">'.__('সক্রিয়').'</span>' : '<span class="badge badge-red">'.__('বন্ধ').'</span>' !!}</td>
                <td class="text-right">@if(!$u->pivot->is_owner && can_do('users.delete'))
                    <form method="post" action="{{ route('staff.destroy', $u) }}" data-confirm="{{ __('অ্যাক্সেস সরাবেন?') }}">@csrf @method('delete')<button class="btn btn-sm btn-light text-rose-600">{{ __('সরান') }}</button></form>@endif</td></tr>
        @endforeach
        </tbody></table>
    </div>
    @if(can_do('users.add'))
    <form method="post" action="{{ route('staff.store') }}" class="card card-pad space-y-3">@csrf
        <h3 class="font-bold text-lg">{{ __('নতুন ইউজারকে অ্যাক্সেস দিন') }}</h3>
        <div><label class="label">{{ __('মোবাইল নম্বর') }}</label><input class="input" name="phone" required inputmode="tel"></div>
        <div><label class="label">{{ __('নাম') }}</label><input class="input" name="name" required></div>
        <div><label class="label">{{ __('রোল') }}</label><select class="input" name="role">@foreach($roles->where('name', '!=', 'Owner') as $r)<option>{{ $r->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('পাসওয়ার্ড (খালি রাখলে অটো তৈরি হবে)') }}</label><input class="input" name="password"></div>
        <button class="btn btn-dark w-full">{{ __('অ্যাক্সেস দিন') }}</button>
        <p class="text-xs muted">{{ __('ইউজার এসএমএস-এ লগইন তথ্য পাবেন।') }}</p>
    </form>
    @endif
</div>
<h2 class="text-xl font-bold mt-6 mb-3">{{ __('রোলসমূহ') }}</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
@foreach($roles as $r)
    <div class="card card-pad"><div class="font-bold">{{ __($r->name) }}</div><div class="muted text-sm">{{ num($r->permissions_count) }} {{ __('টি অনুমতি') }}</div>
        @if($r->name !== 'Owner' && can_do('users.edit'))<div class="mt-2 flex gap-2"><a href="{{ route('roles.edit', $r) }}" class="btn btn-sm btn-light">{{ __('এডিট') }}</a>
        <form method="post" action="{{ route('roles.destroy', $r) }}" data-confirm="{{ __('রোল মুছবেন?') }}">@csrf @method('delete')<button class="btn btn-sm btn-light text-rose-600">{{ __('মুছুন') }}</button></form></div>@endif
    </div>
@endforeach
</div>
@endsection
