@extends('admin.layouts.default_layout')
@section('content')
<?php

use Carbon\Carbon;
?>

<div class="header">
	<h1 class="page-header">

	</h1>
	<ol class="breadcrumb">
		<li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
		<li><a href="{{URL::to('admin/subscription-plans/')}}">Subscription Plans</a></li>
		<li class="active">{{ trans("View") }}</li>
	</ol>


</div>

<div id="page-inner">

	<div class="row">
		<div class="col-xs-12">
			<div class="panel panel-default">

				<div class="panel-body">
					<div class="table-responsive">
						<table class="table table-striped table-bordered table-hover">
							<thead>
								<tr style="background-color:#f5eceb; color:white;">
									<th width="30%" height="50%" class="" colspan="2" style="color:white;font-size:14px;">Subscription Plan Information</th>
								</tr>
							</thead>
							<tbody>
								<tr>
									<th>Plan Name:</th>
									<td>{{ isset($plans->plan_name) ? $plans->plan_name:'' }}</td>
								</tr>

								<tr>
									<th>Amount:</th>
									<td>{{ $plans->price }}</td>
								</tr>
								<tr>
									<th>Duration (In Days):</th>
									<td>{{ $plans->validity }}</td>
								</tr>
								<tr>
									<th>Description:</th>
									<td>{{ $plans->description }}</td>
								</tr>
								<tr>
									<th>Premium Feature 1:</th>
									<td>{{ $plans->premium_feature_1 }}</td>
								</tr>
								<tr>
									<th>Premium Feature 2:</th>
									<td>{{ $plans->premium_feature_2 }}</td>
								</tr>
								<tr>
									<th>Premium Feature 3:</th>
									<td>{{ $plans->premium_feature_3 }}</td>
								</tr>
								<tr>
									<th>Premium Feature 4:</th>
									<td>{{ $plans->premium_feature_3 }}</td>
								</tr>
								<tr>
									<th>Status:</th>
									<td>{!! $plans->status == 1 ? '<span class="label label-success">Active</span>' : '<span class="label label-danger">In active</span>' !!}</td>
								</tr>
								<tr>
									<th>Created Date:</th>
									<td>{{ !empty($plans->created_at) ? Carbon::parse($plans->created_at)->format('Y-m-d h:i:s A') : '' }}</td>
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
