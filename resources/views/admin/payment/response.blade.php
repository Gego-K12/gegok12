@extends('layouts.admin.layout')

@section('content')

{{-- Verification is done in Admin\PaymentController@response; this view only displays it. --}}

<div class="main">
	<div>
    	<img src="{{ asset('/uploads/payumoney.png') }}">
    </div>

    <div class="dv">
        <span class="text">
            <label>Transaction ID:</label>
        </span>
        <span>{{ $txnid }}</span>
    </div>
    
    <div class="dv">
        <span class="text">
            <label>Amount:</label>
        </span>
        <span>{{ $amount }}</span>    
    </div>
    
    <div class="dv">
        <span class="text">
            <label>Info:</label>
        </span>
        <span>{{ $productInfo }}</span>
    </div>

    <div class="dv">
        <span class="text">
            <label>Plan ID :</label>
        </span>
        <span>{{ $udf1 }}</span>
    </div>
    
    <div class="dv">
        <span class="text">
            <label>First Name:</label>
        </span>
        <span>{{ $firstname }}</span>
    </div>
    
    <div class="dv">
        <span class="text">
            <label>Email ID:</label>
        </span>
        <span>{{ $email }}</span>
    </div>
    
    <div class="dv">
        <span class="text">
            <label>Transaction Status:</label>
        </span>
        <span>{{ $status }}</span>
    </div>
    
    <div class="dv">
        <span class="text">
            <label>Message:</label>
        </span>
        <span> {{ $msg }}</span>
    </div>
</div>

@endsection

@push('scripts')

<style type="text/css">
    .main {
        margin-left:30px;
        font-family:Verdana, Geneva, sans-serif, serif;
    }
    .text {
        float:left;
        width:180px;
    }
    .dv {
        margin-bottom:5px;
    }
</style>

@endpush