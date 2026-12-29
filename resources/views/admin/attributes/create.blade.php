@extends('eav::admin.layout')
@section('title', __('Create EAV attribute'))
@section('content')
    <h1>{{ __('Create EAV attribute') }}</h1>
    <form method="post" action="{{ route('eav_attributes.store') }}">
        @csrf
        @include('eav::admin.attributes._form')
    </form>
@endsection
