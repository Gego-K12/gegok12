@extends('layouts.teacher.layout')

@section('content')
    @include('partials.message')
    @livewire('teacher.assignment.assignment-list')
@endsection