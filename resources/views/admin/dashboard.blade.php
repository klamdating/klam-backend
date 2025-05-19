@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li class="active">Dashboard</li>
    </ol>
</div>

<section id="page-inner" class="admin-dashboard">

    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form', 'route' => 'admin.dashboard', 'class' => 'form-inline', 'method' => 'get','onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
                    <div class="form-group">
                        {{ Form::text('from', isset($searchData['from']) ? $searchData['from'] : '', ['id' => 'from', 'class' => 'form-control datepicker', 'placeholder' => 'From Date']) }}
                    </div>
                    <div class="form-group">
                        {{ Form::text('to', isset($searchData['to']) ? $searchData['to'] : '', ['id' => 'to', 'class' => 'form-control datepicker', 'placeholder' => 'To Date']) }}
                    </div>
                    @error('to')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                    <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                    <a href="{{ Route('admin.dashboard') }}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans('Reset') }}</a>
                    {{ Form::close() }}

                </div>
            </div>
        </div>
    </div>


    <!-- Small boxes (Stat box) -->
    <div class="row" >
		{{-- Total Number of Sub Admin  --}}
        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="board">
            <a href="{{Route('admin.listSubadmin')}}?from=<?php if(isset($_GET['from'])) echo $_GET['from']; ?>&to=<?php if(isset($_GET['to'])) echo $_GET['to']; ?>">
                   
                <div class="panel panel-primary">
                    <div class="number">
                        <h3>
                            <h3>{{ isset($subAdmin) ? $subAdmin : '' }}</h3>
                            <small>Total Number of Sub Admin</small>
                        </h3>
                    </div>
                    <div class="icon">
                        <i class="fa fa-users fa-5x fa-5x green"></i>
                    </div>
                </div>
            </a>
            </div>
        </div>
        {{-- Total Number of Users --}}
        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="board">
            <a href="{{Route('admin.listUsers')}}?from=<?php if(isset($_GET['from'])) echo $_GET['from']; ?>&to=<?php if(isset($_GET['to'])) echo $_GET['to']; ?>">
                  
                <div class="panel panel-primary">
                    <div class="number">
                        <h3>
                            <h3>{{ isset($totalUser) ? $totalUser : '' }}</h3>
                            <small>Total Number of Users</small>
                        </h3>
                    </div>
                    <div class="icon">
                        <i class="fa fa-user fa-5x blue"></i>
                    </div>
                </div>
            </a>
            </div>
        </div>
        {{-- Total Number of Paid user  --}}
        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="board">
            <a href="{{Route('admin.listUsers')}}?from=<?php if(isset($_GET['from'])) echo $_GET['from']; ?>&to=<?php if(isset($_GET['to'])) echo $_GET['to']; ?>&subscription_type=1">
             
                <div class="panel panel-primary">
                    <div class="number">
                        <h3>
                            <h3>{{ isset($paidUser) ? $paidUser : '' }}</h3>
                            <small>Total Number of Paid users</small>
                        </h3>
                    </div>
                    <div class="icon">
                        <i class="fa fa-user fa-5x fa-5x green"></i>
                    </div>
                </div>
            </a>
            </div>
        </div>
        {{-- Total Number of Un-Paid user  --}}
        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="board">
            <a href="{{Route('admin.listUsers')}}?from=<?php if(isset($_GET['from'])) echo $_GET['from']; ?>&to=<?php if(isset($_GET['to'])) echo $_GET['to']; ?>&subscription_type=0">
                <div class="panel panel-primary">
                    <div class="number">
                        <h3>
                            <h3>{{ isset($unPaidUser) ? $unPaidUser : '' }}</h3>
                            <small>Total Number of Un-Paid users</small>
                        </h3>
                    </div>
                    <div class="icon">
                        <i class="fa fa-user fa-5x fa-5x red"></i>
                    </div>
                </div>
            </a>
            </div>
        </div>


        {{-- Total Number of Active Users  --}}
        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="board">
            <a href="{{Route('admin.listUsers')}}?from=<?php if(isset($_GET['from'])) echo $_GET['from']; ?>&to=<?php if(isset($_GET['to'])) echo $_GET['to']; ?>&status=1">
                  
                <div class="panel panel-primary">
                    <div class="number">
                        <h3>
                            <h3>{{ isset($activeUser) ? $activeUser : '' }}</h3>
                            <small>Total Number of Active Users</small>
                        </h3>
                    </div>
                    <div class="icon">
                        <i class="fa fa-user fa-5x fa-5x green"></i>
                    </div>
                </div>
            </a>
            </div>
        </div>
        {{-- Total Number of Inactive Users --}}
        <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="board">
            <a href="{{Route('admin.listUsers')}}?from=<?php if(isset($_GET['from'])) echo $_GET['from']; ?>&to=<?php if(isset($_GET['to'])) echo $_GET['to']; ?>&status=0">
                  
                <div class="panel panel-primary">
                    <div class="number">
                        <h3>
                            <h3>{{ isset($inActiveUser) ? $inActiveUser : '' }}</h3>
                            <small>Total Number of Inactive Users</small>
                        </h3>
                    </div>
                    <div class="icon">
                        <i class="fa fa-user fa-5x  red"></i>
                    </div>
                </div>
            </a>
            </div>
        </div>

         {{-- Total Number of Inactive Users --}}
         <div class="col-md-4 col-sm-12 col-xs-12">
            <div class="board">
                <div class="panel panel-primary">
                    <div class="number">
                        <h3>
                            <h3>{{ isset($totalPayment) ? '$'.$totalPayment : '' }}</h3>
                            <small>Total Earnings</small>
                        </h3>
                    </div>
                    <div class="icon">
                        <i class="fa fa-money fa-5x  red"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

</section>

@stop
