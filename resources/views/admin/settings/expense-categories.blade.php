@extends('income-expense::layouts.module')

@section('content')
    @livewire('income-expense.admin.category-manager', ['type' => 'expense'])
@endsection
