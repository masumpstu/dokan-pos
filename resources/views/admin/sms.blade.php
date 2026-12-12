@extends('layouts.app')
@section('title', __('এসএমএস গেটওয়ে'))
@section('content')
<x-page-header :title="__('এসএমএস গেটওয়ে')"/>
<form method="post" action="{{ route('admin.sms.save') }}" class="card card-pad max-w-2xl space-y-3 mb-4" x-data="{d:'{{ $driver }}'}">@csrf
    <div><label class="label">{{ __('প্রোভাইডার') }}</label><select class="input" name="sms_driver" x-model="d">@foreach($drivers as $k => $dr)<option value="{{ $k }}">{{ $dr['label'] }}</option>@endforeach</select></div>
    @foreach($drivers as $k => $dr)<div x-show="d==='{{ $k }}'" class="grid grid-cols-2 gap-2">@foreach($dr['fields'] as $f)<div class="{{ $f === 'params' ? 'col-span-2' : '' }}"><label class="label">{{ $f }}</label>
        @if($f === 'params')<textarea class="input font-mono text-xs" rows="4" name="config[{{ $k }}][{{ $f }}]" placeholder="api_key=XXXX&#10;to={phone88}&#10;msg={message}">{{ $driver === $k ? ($config[$f] ?? '') : '' }}</textarea>
        @elseif($f === 'method')<select class="input" name="config[{{ $k }}][{{ $f }}]"><option>GET</option><option @selected(($config[$f] ?? '') === 'POST')>POST</option></select>
        @else<input class="input" name="config[{{ $k }}][{{ $f }}]" value="{{ $driver === $k ? ($config[$f] ?? '') : '' }}">@endif</div>@endforeach</div>@endforeach
    <div><label class="label">{{ __('টেস্ট নম্বর (ঐচ্ছিক)') }}</label><input class="input" name="test_phone" placeholder="01XXXXXXXXX"></div>
    <button class="btn btn-dark">{{ __('সেভ') }}</button>
</form>
<div class="card overflow-x-auto"><div class="p-4 font-bold">{{ __('সব এসএমএস লগ') }}</div><table class="tbl"><tbody>@foreach($logs as $l)<tr><td class="text-sm">{{ bdate($l->created_at) }}</td><td>{{ $l->phone }}</td><td class="text-xs">{{ \Illuminate\Support\Str::limit($l->message, 80) }}</td><td>{{ $l->type }}</td><td><span class="badge {{ $l->status === 'sent' ? 'badge-green' : 'badge-red' }}">{{ $l->status }}</span></td></tr>@endforeach</tbody></table><div class="p-3">{{ $logs->links() }}</div></div>
@endsection
