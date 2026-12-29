@extends('eav::admin.layout')
@section('title', __('Edit EAV attribute'))
@section('content')
    <h1>{{ __('Edit EAV attribute') }}</h1>
    <form method="post" action="{{ route('eav_attributes.update', $attribute['id']) }}">
        @csrf @method('PUT')
        @include('eav::admin.attributes._form')
    </form>
@endsection
