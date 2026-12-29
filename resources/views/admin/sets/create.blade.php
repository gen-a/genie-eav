@extends('eav::admin.layout')

@section('title', __('Create EAV set'))

@section('content')
    <h1>{{ __('Create EAV set') }}</h1>
    <form method="post" action="{{ route('eav_sets.store') }}">
        @csrf
        @include('eav::admin.sets._form')
    </form>
@endsection
