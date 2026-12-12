@extends('layouts.app')
@section('title', __('ট্রেনিং ভিডিও'))
@section('content')
<x-page-header :title="__('ট্রেনিং ভিডিও (YouTube)')"/>
<form method="post" action="{{ route('admin.training.save') }}" class="card card-pad max-w-3xl space-y-2" x-data="{v: @js($videos ?: [['title' => '', 'url' => '']])}">@csrf
    <template x-for="(x, i) in v" :key="i"><div class="flex gap-2"><input class="input" :name="`videos[${i}][title]`" x-model="x.title" placeholder="{{ __('শিরোনাম') }}"><input class="input" :name="`videos[${i}][url]`" x-model="x.url" placeholder="https://youtu.be/..."><button type="button" class="text-rose-600" @click="v.splice(i,1)">✕</button></div></template>
    <div class="flex gap-2"><button type="button" class="btn btn-light" @click="v.push({title:'', url:''})">+ {{ __('ভিডিও') }}</button><button class="btn btn-dark">{{ __('সেভ') }}</button></div>
</form>
@endsection
