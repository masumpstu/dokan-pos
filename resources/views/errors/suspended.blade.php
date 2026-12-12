@extends('layouts.guest')
@section('title', __('দোকান স্থগিত'))
@section('content')
<div class="card card-pad text-center"><h2 class="text-2xl font-bold mb-2">{{ __('আপনার দোকানটি স্থগিত করা হয়েছে') }}</h2>
<p class="muted mb-4">{{ __('বিস্তারিত জানতে সাপোর্টে যোগাযোগ করুন') }}: {{ num(\App\Support\Settings::platform('support_phone')) }}</p>
<form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-dark">{{ __('লগআউট') }}</button></form></div>
@endsection
