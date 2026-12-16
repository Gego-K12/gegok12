@extends('layouts.admin.layout')

@section('content')
    <div class="relative">
        @include('partials.message')
        @livewire('admin.telephonedirectory.telephonedirectory-list')
   </div>
@endsection