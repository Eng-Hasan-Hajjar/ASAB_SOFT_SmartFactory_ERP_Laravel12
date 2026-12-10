@extends('errors.layout')
@section('code', '500')
@section('title', __('Server error'))
@section('message'){{ __('Something went wrong on our side. The incident has been logged.') }}@endsection
