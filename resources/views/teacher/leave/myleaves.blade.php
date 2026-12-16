@extends('layouts.teacher.layout')

@section('content')
    <div class="relative">
        @include('partials.message')
        @livewire('teacher.leave.my-leave-list')
    </div>
@endsection