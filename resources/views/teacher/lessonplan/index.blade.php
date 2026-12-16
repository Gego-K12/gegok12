@extends('layouts.teacher.layout')

@section('content')
  @include('partials.message')
  @livewire('teacher.lessonplan.lesson-plan-list')
@endsection