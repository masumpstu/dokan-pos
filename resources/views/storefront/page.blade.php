@extends('storefront.layout')
@section('title', __($page->title))
@section('content')<article class="max-w-3xl mx-auto card card-pad"><h1 class="text-2xl font-bold mb-4">{{ __($page->title) }}</h1><div class="whitespace-pre-line">{{ $page->body }}</div></article>@endsection
