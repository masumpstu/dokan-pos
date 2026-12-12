@extends('pdf.layout')
@section('title', __('হিসাব বিবরণী'))
@section('content')
<p><b>{{ $contact->name }}</b> · {{ num($contact->phone) }} · {{ $contact->address }}</p>
@include('duebook._statement_table')
@endsection
