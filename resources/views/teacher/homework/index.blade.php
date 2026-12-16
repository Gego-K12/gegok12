@extends('layouts.teacher.layout')

@section('content')
@include('partials.message')
@livewire('teacher.homework.homework-list')
@endsection