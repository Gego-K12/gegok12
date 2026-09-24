@extends('income-expense::layouts.module')

@section('content')
    @livewire('income-expense.admin.account-manager', ['usableFor' => 'expense'])
@endsection
