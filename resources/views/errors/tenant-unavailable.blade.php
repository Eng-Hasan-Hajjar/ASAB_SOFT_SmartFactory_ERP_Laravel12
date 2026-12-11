@extends('errors.layout')
@section('code', '403')
@section('title', __('tenant_unavailable.title.'.$status))
@section('message')
    {{ __('tenant_unavailable.message.'.$status, ['name' => $tenant->displayName()]) }}
    @if ($tenant->status_reason && in_array($status, ['suspended', 'inactive']))<br><span class="text-sm">{{ __('Reason') }}: {{ $tenant->status_reason }}</span>@endif
    <br><span class="text-sm">{{ __('Your factory data is kept safely and access returns as soon as the licence is renewed or reactivated.') }}</span>
@endsection
