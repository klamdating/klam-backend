@extends('admin.layouts.default_layout')
@section('content')
<?php 
use Carbon\Carbon; 
?>

<div class="header"> 
            <h1 class="page-header">
               
                <!-- <small>Welcome John Doe</small> -->
            </h1>
            <ol class="breadcrumb">
	          <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
	          <li><a href="{{URL::to('admin/payments/')}}">Payment</a></li>
	          <li class="active">{{ trans("View") }}</li>
	        </ol> 
       

</div>

<div id="page-inner">

<div class="row">
<div class="col-xs-12">					
    <div class="panel panel-default">
        <!-- <div class="panel-heading">
            <div class="card-title">
                <div class="title">Inline form</div>
            </div>
        </div> -->
        <div class="panel-body">


        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover">
				<thead>
					<tr style="background-color:#f5eceb; color:white;">
						<th  width="30%" height="50%" class="" colspan="2" style="font-size:14px;">Payment Information</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<th>User Name:</th>
						<td>{{ isset($payments->user->full_name) ? $payments->user->full_name:'' }}</td>
					</tr>
<!-- 					<tr>
						<th  width="30%" class="">Username:</th>
						<td data-th='Full Name' class="txtFntSze">{{ isset($userDetails->username) ? $userDetails->username:'' }}</td>
					</tr> -->
					<tr>
						<th>Subscription Plans:</th>
						<td>{{ isset($payments->subscriptionPlans->plan_name)?$payments->subscriptionPlans->plan_name:"" }}</td>
					</tr>
					<tr>
						<th>Transaction Id:</th>
						<td>{{ $payments->transaction_id }}</td>
					</tr>
					<tr>
						<th>Amount:</th>
						<td>{{ $payments->amount }}</td>
					</tr>
					<tr>
						<th>Payment Date:</th>
						<td>{{ isset($payments->created_at) ?  date('Y-m-d h:i:s A',strtotime($payments->created_at)) : ''}}</td>
					</tr>

					
				</tbody>


            </table>
        </div>


        </div>
    </div>
</div>
</div>
</div>






@stop
