@extends('layouts.print')

@section('title', 'Payslips')

@section('content')
    @foreach ($payslips as $payslip)
        @include('payslips.partials.statement')
    @endforeach
@endsection
