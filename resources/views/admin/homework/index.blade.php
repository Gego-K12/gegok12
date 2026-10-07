@extends('layouts.admin.layout')

@section('content')
    @include('partials.message')
    @livewire('admin.homework.homework-list')
@endsection
