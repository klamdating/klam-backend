@extends('admin.layouts.default_layout')

@section('content')
<div class="header">
    <ol class="breadcrumb">
        <li class="active">Dashboard</li>
    </ol>
</div>

<section id="page-inner" class="admin-dashboard">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
{{ Form::open(['role' => 'form', 'route' => 'admin.dashboard',
'class' => 'form-inline', 'method' => 'get', 'onSubmit' => 'return checkDate();']) }}
                        {{ Form::hidden('display') }}
                        <div class="form-group">
 {{ Form::text('from', $searchData['from'] ?? '', ['id' => 'from',
'class' => 'form-control datepicker', 'placeholder' => 'From Date']) }}
                        </div>
                        <div class="form-group">
                            {{ Form::text('to', $searchData['to'] ?? '', ['id' => 'to',
'class' => 'form-control datepicker', 'placeholder' => 'To Date']) }}
                        </div>
                        @error('to')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                            <i class="fa fa-refresh"></i> {{ trans('Reset') }}
                        </a>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>

    <!-- Dashboard Boxes -->
    <div class="row">
        {{-- Total Sub Admins --}}
        <x-admin.dashboard-box
            route="admin.listSubadmin"
            :count="$subAdmin"
            label="Total Number of Sub Admin"
            icon="fa-users green"
            :from="request('from')"
            :to="request('to')" />

        {{-- Total Users --}}
        <x-admin.dashboard-box
            route="admin.listUsers"
            :count="$totalUser"
            label="Total Number of Users"
            icon="fa-user blue"
            :from="request('from')"
            :to="request('to')" />

        {{-- Paid Users --}}
        <x-admin.dashboard-box
            route="admin.listUsers"
            :count="$paidUser"
            label="Total Number of Paid Users"
            icon="fa-user green"
            :from="request('from')"
            :to="request('to')"
            :params="['subscription_type' => 1]" />

        {{-- Unpaid Users --}}
        <x-admin.dashboard-box
            route="admin.listUsers"
            :count="$unPaidUser"
            label="Total Number of Un-Paid Users"
            icon="fa-user red"
            :from="request('from')"
            :to="request('to')"
            :params="['subscription_type' => 0]" />

        {{-- Active Users --}}
        <x-admin.dashboard-box
            route="admin.listUsers"
            :count="$activeUser"
            label="Total Number of Active Users"
            icon="fa-user green"
            :from="request('from')"
            :to="request('to')"
            :params="['status' => 1]" />

        {{-- Inactive Users --}}
        <x-admin.dashboard-box
            route="admin.listUsers"
            :count="$inActiveUser"
            label="Total Number of Inactive Users"
            icon="fa-user red"
            :from="request('from')"
            :to="request('to')"
            :params="['status' => 0]" />

        {{-- Total Earnings --}}
        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="board">
                <div class="panel panel-primary">
                    <div class="number">
                        <h3>${{ $totalPayment ?? '0.00' }}</h3>
                        <small>Total Earnings</small>
                    </div>
                    <div class="icon">
                        <i class="fa fa-money fa-5x red"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@stop
