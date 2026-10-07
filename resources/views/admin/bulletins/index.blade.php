@extends('layouts.admin.layout')

@section('content')

@include('partials.message')
@livewire('admin.magazine.magazine-list')

@endsection
