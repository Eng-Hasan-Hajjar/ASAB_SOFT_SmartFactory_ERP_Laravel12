@extends('errors.layout')
@section('code', '503')
@section('title', __('Under maintenance'))
@section('message'){{ __('The system is temporarily under maintenance. Please try again shortly.') }}@endsection
