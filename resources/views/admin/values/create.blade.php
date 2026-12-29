@extends('eav::admin.layout')
@section('title', __('Create EAV value'))
@section('content')
    <h1>{{ __('Create EAV value') }}</h1>
    <form method="post" enctype="multipart/form-data" action="{{ route('eav_values.store') }}">
        @csrf
        @include('eav::admin.values._form')
    </form>
@endsection
