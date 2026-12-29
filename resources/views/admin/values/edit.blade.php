@extends('eav::admin.layout')
@section('title', __('Edit EAV value'))
@section('content')
    <h1>{{ __('Edit EAV value') }}</h1>
    <form method="post" enctype="multipart/form-data" action="{{ route('eav_values.update', $value['id']) }}">
        @csrf @method('PUT')
        @include('eav::admin.values._form')
    </form>
@endsection
