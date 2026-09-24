@extends('layouts.admin.layout')


@section('additional-styles')
        <style>
            #playerContainer,
            .player {
                width: 100%;
                height: auto;
                min-height: 400px;
                background-color: black;
                outline: none;
            }
        </style>
@endsection


@section('base-content')
  @include('income-expense::layouts.navbar')
  @yield('content')
@endsection
