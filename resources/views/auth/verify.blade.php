@extends('layouts.guest')
@section('title', __('মোবাইল যাচাই'))
@section('content')
<div class="card card-pad">
    <h2 class="text-2xl font-bold mb-1">{{ __('মোবাইল নম্বর যাচাই') }}</h2>
    <p class="muted mb-4">{{ num($phone) }} {{ __('নম্বরে একটি কোড পাঠানো হয়েছে।') }}</p>
    <form method="post" action="{{ route('register.verify.store') }}" class="space-y-3">@csrf
        <input class="input text-center text-2xl tracking-[.5em]" name="code" inputmode="numeric" maxlength="6" required autofocus>
        <button class="btn btn-dark w-full">{{ __('যাচাই করুন') }}</button>
    </form>
    <form method="post" action="{{ route('register.verify.store') }}" class="mt-3 text-center">@csrf<input type="hidden" name="resend" value="1"><button class="text-sm text-primary">{{ __('আবার কোড পাঠান') }}</button></form>
</div>
@endsection
