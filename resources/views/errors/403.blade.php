@extends('errors.layout')
@section('code', '403')
@section('title', __('Access denied'))
@section('message'){{ $exception->getMessage() && ! str_starts_with($exception->getMessage(), 'This action') ? $exception->getMessage() : __('You do not have permission to perform this action.') }}@endsection
