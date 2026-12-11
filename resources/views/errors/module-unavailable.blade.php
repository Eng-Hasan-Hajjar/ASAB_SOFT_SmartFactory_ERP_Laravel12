@extends('errors.layout')
@section('code', '403')
@section('title', __('Module not included in your licence'))
@section('message'){{ __('The ":module" module is not enabled for this factory. Contact ASAB SOFT to extend your licence.', ['module' => __('module.'.$module)]) }}@endsection
