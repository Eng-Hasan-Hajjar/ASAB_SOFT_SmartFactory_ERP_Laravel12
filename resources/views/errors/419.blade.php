@extends('errors.layout')
@section('code', '419')
@section('title', __('Session expired'))
@section('message'){{ __('Your session has expired. Please refresh the page and try again.') }}@endsection
