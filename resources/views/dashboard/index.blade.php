@extends('layouts.app')
@section('content')
<div class="card card-pad"><h1 class="text-2xl font-bold">{{ __('স্বাগতম') }}, {{ auth()->user()->name }}</h1></div>
@endsection
