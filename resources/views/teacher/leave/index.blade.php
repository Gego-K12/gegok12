@extends('layouts.teacher.layout')

@section('content')
  	@include('partials.message')
  	@if($user_type == 'apply')
    	@livewire('teacher.leave.my-leave-list', ['pageTitle' => 'Leave Applications'])
  	@elseif($user_type == 'check')
    	@livewire('teacher.leave.leave-check-list')
  	@endif
@endsection