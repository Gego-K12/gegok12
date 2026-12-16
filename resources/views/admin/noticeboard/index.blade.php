@extends('layouts.admin.layout')

@section('content')
@include('partials.message')
@livewire('admin.noticeboard.noticeboard-list')
@endsection
