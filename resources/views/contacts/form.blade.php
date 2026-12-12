@extends('layouts.app')
@section('title', __('কন্টাক্ট'))
@section('content')
<x-page-header :title="$contact->exists ? __('কন্টাক্ট এডিট') : __('নতুন কন্টাক্ট')" :back="route('contacts.index', ['type' => $contact->type])"/>
<form method="post" enctype="multipart/form-data" action="{{ $contact->exists ? route('contacts.update', $contact) : route('contacts.store') }}" class="card card-pad max-w-2xl grid md:grid-cols-2 gap-3" x-data="{type: '{{ old('type', $contact->type) }}'}">
    @csrf @if($contact->exists) @method('put') @endif
    <div class="md:col-span-2"><label class="label">{{ __('ধরন') }}</label><div class="pill-tabs">@foreach(\App\Models\Contact::TYPES as $k => $l)<label :class="type==='{{ $k }}'&&'active'" class="cursor-pointer"><input type="radio" name="type" value="{{ $k }}" x-model="type" class="hidden" @disabled($contact->exists && $contact->type !== $k)>{{ __($l) }}</label>@endforeach</div></div>
    <div><label class="label">{{ __('নাম') }} *</label><input class="input" name="name" value="{{ old('name', $contact->name) }}" required></div>
    <div><label class="label">{{ __('মোবাইল') }}</label><input class="input" name="phone" inputmode="tel" value="{{ old('phone', $contact->phone) }}"></div>
    <div><label class="label">{{ __('ইমেইল') }}</label><input class="input" type="email" name="email" value="{{ old('email', $contact->email) }}"></div>
    <div><label class="label">{{ __('ঠিকানা') }}</label><input class="input" name="address" value="{{ old('address', $contact->address) }}"></div>
    <template x-if="type==='employee'"><div><label class="label">{{ __('পদবি') }}</label><input class="input" name="designation" value="{{ old('designation', $contact->designation) }}"></div></template>
    <template x-if="type==='employee'"><div><label class="label">{{ __('মাসিক বেতন') }}</label><input class="input" name="salary" value="{{ old('salary', $contact->salary) }}"></div></template>
    @unless($contact->exists)
    <div><label class="label">{{ __('আগের বাকি (শুরুর ব্যালান্স)') }}</label><input class="input" name="opening_balance" inputmode="decimal" value="{{ old('opening_balance', 0) }}"></div>
    <div><label class="label">{{ __('বাকির ধরন') }}</label><select class="input" name="opening_side"><option value="receivable" :selected="type!=='supplier'">{{ __('আমি পাবো') }}</option><option value="payable" :selected="type==='supplier'">{{ __('আমি দেবো') }}</option></select></div>
    @endunless
    <div><label class="label">{{ __('ছবি') }}</label><input type="file" name="photo" accept="image/*" class="text-sm"></div>
    <div class="md:col-span-2"><label class="label">{{ __('নোট') }}</label><textarea class="input" name="note" rows="2">{{ old('note', $contact->note) }}</textarea></div>
    <div class="md:col-span-2"><button class="btn btn-dark">{{ __('সেভ করুন') }}</button></div>
</form>
@endsection
