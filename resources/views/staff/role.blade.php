@extends('layouts.app')
@section('title', __('রোল'))
@section('content')
<form method="post" action="{{ $role ? route('roles.update', $role) : route('roles.store') }}" class="card card-pad" x-data>@csrf
    <h1 class="text-2xl font-bold mb-4">{{ $role ? __('রোল এডিট') : __('নতুন রোল') }}</h1>
    <div class="max-w-sm mb-4"><label class="label">{{ __('রোলের নাম') }}</label><input class="input" name="name" value="{{ old('name', $role?->name) }}" required></div>
    <div class="overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('মডিউল') }}</th>@foreach(config('dokan.action_labels') as $a => $l)<th class="text-center">{{ __($l) }}</th>@endforeach</tr></thead><tbody>
    @foreach(config('dokan.modules') as $m => $actions)
        <tr><td class="font-semibold">{{ __(config('dokan.module_labels.'.$m)) }}</td>
        @foreach(array_keys(config('dokan.action_labels')) as $a)
            <td class="text-center">@if(in_array($a, $actions))<input type="checkbox" class="w-5 h-5" name="permissions[]" value="{{ $m }}.{{ $a }}" @checked(in_array("$m.$a", $has))>@endif</td>
        @endforeach</tr>
    @endforeach
    </tbody></table></div>
    <div class="mt-4 flex gap-2"><button class="btn btn-dark">{{ __('সেভ করুন') }}</button><a href="{{ route('staff.index') }}" class="btn btn-light">{{ __('বাতিল') }}</a></div>
</form>
@endsection
