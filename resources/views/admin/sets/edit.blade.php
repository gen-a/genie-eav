@extends('eav::admin.layout')

@section('title', __('Edit EAV set'))

@section('content')
    <h1>{{ __('Edit EAV set') }}</h1>
    <form method="post" action="{{ route('eav_sets.update', $set['id']) }}">
        @csrf
        @method('PUT')
        @include('eav::admin.sets._form')
    </form>
@endsection
