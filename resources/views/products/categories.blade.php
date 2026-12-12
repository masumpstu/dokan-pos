@extends('layouts.app')
@section('title', __('ক্যাটাগরি'))
@section('content')
<x-page-header :title="__('ক্যাটাগরি ও একক')" :back="route('products.index')"/>
<div class="grid lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 card card-pad">
        <form method="post" action="{{ route('categories.store') }}" class="flex flex-wrap gap-2 mb-4">@csrf
            <input class="input flex-1 min-w-40" name="name" placeholder="{{ __('ক্যাটাগরির নাম') }}" required>
            <select class="input w-auto" name="parent_id"><option value="">{{ __('প্রধান ক্যাটাগরি') }}</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ __('সাব') }}: {{ $c->name }}</option>@endforeach</select>
            <button class="btn btn-dark">+ {{ __('যোগ') }}</button>
        </form>
        @forelse($categories as $c)
            <div class="border rounded-xl p-3 mb-2" style="border-color:var(--line)" x-data="{e:false}">
                <div class="flex items-center gap-2">
                    <span class="font-bold flex-1" x-show="!e">{{ $c->name }} <span class="muted text-sm">({{ num($c->products_count) }})</span></span>
                    <form x-show="e" x-cloak method="post" action="{{ route('categories.update', $c) }}" class="flex gap-1 flex-1">@csrf @method('put')<input class="input py-1" name="name" value="{{ $c->name }}"><button class="btn btn-sm btn-dark">✓</button></form>
                    <button class="btn btn-sm btn-light" @click="e=!e"><x-icon name="edit" class="w-4 h-4"/></button>
                    <form method="post" action="{{ route('categories.destroy', $c) }}" data-confirm="{{ __('মুছবেন?') }}">@csrf @method('delete')<button class="btn btn-sm btn-light text-rose-600"><x-icon name="trash" class="w-4 h-4"/></button></form>
                </div>
                @if($c->children->count())<div class="mt-2 flex flex-wrap gap-2">@foreach($c->children as $s)
                    <span class="badge badge-gray gap-2">{{ $s->name }} ({{ num($s->products_count) }})<form method="post" action="{{ route('categories.destroy', $s) }}" class="inline">@csrf @method('delete')<button class="text-rose-600">✕</button></form></span>@endforeach</div>@endif
            </div>
        @empty <x-empty/> @endforelse
    </div>
    <div class="card card-pad">
        <h3 class="font-bold mb-2">{{ __('একক (Unit)') }}</h3>
        <form method="post" action="{{ route('units.store') }}" class="flex gap-2 mb-3">@csrf<input class="input" name="name" required placeholder="{{ __('যেমন: কেজি') }}"><button class="btn btn-dark">+</button></form>
        <div class="flex flex-wrap gap-2">
            @foreach($units as $u)<span class="badge badge-blue gap-2">{{ $u->name }}<form method="post" action="{{ route('units.destroy', $u) }}" class="inline">@csrf @method('delete')<button>✕</button></form></span>@endforeach
            @foreach(config('dokan.units') as $u)<span class="badge badge-gray">{{ $u }}</span>@endforeach
        </div>
    </div>
</div>
@endsection
