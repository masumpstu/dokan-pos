@extends('layouts.app')
@section('title', __('অ্যাপ ট্রেনিং'))
@section('content')
<x-page-header :title="__('অ্যাপ ট্রেনিং')" :subtitle="__('ভিডিও দেখে সহজে শিখুন')"/>
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
@forelse($videos as $v)<div class="card overflow-hidden"><div class="aspect-video"><iframe class="w-full h-full" src="https://www.youtube-nocookie.com/embed/{{ $v['id'] }}" loading="lazy" allowfullscreen></iframe></div><div class="p-3 font-semibold">{{ $v['title'] ?? '' }}</div></div>
@empty<div class="col-span-full card"><x-empty icon="play" :text="__('এখনো কোনো ভিডিও যোগ করা হয়নি')"/></div>@endforelse
</div>
@endsection
