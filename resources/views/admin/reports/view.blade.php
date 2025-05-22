@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
<ol class="breadcrumb">
<li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
<li><a href="{{route('admin.listUsers')}}">Users</a></li>
<li class="active">{{ trans("View") }}</li>
</ol>
</div>
<div id="page-inner">
<div class="row">
<div class="col-xs-12">
<div class="panel panel-default">
<div class="panel-body">
<div class="table-responsive">
<table class="table table-striped table-bordered table-hover" aria-describedby="mydesc">
<thead>
<tr style="background-color:#f5eceb; color:white;">
	<th class="" colspan="2" style="font-size:14px;">PROFILE INFORMATION</th>
</tr>
</thead>
<tbody>
<?php if($data->image){ ?>
	<tr>
		<th  class="">Photo:</th>
		<td data-th='Full Name' class="txtFntSze">
			<img alt="gg" src="{{url('public/uploads/users/'.$data->image) }}" width="100px">
		</td>
	</tr>
<?php } ?>

<tr>
	<th class="">Name:</th>
	<td data-th='Full Name' class="txtFntSze">
		{{ isset($data->full_name) ? ($data->full_name):'' }}</td>
</tr>
<tr>
	<th class="">Phone Number:</th>
	<td data-th='phone_number' class="txtFntSze">
		{{ isset($data->phone_number) ? $data->phone_number :'' }}</td>
</tr>
<tr>
	<th class="">Gender:</th>
	<td data-th='gender' class="txtFntSze">
		{{ ($data->gender==1)?"Male":"Female" }}</td>
</tr>
<tr>
	<th class="">Interested In:</th>
	<td data-th='gender' class="txtFntSze">
		{{ ($data->interested_in==1)?"Looking for men":"Looking for women" }}</td>
</tr>
<tr>
	<th class="">Height:</th>
	<td data-th='gender' class="txtFntSze">
		{{ $data->height_type." ".$data->height }}</td>
</tr>
<tr>
	<th class="">Body Types:</th>
	<td data-th='body_types' class="txtFntSze">{{ $body_types }}</td>
</tr>
<tr>
	<th class="">Religions:</th>
	<td data-th='religions' class="txtFntSze">{{ $religions }}</td>
</tr>
<tr>
	<th class="">Looking For:</th>
	<td data-th='looking_for' class="txtFntSze">{{ $looking_for }}</td>
</tr>
<tr>
	<th class="">Drinking:</th>
	<td data-th='looking_for' class="txtFntSze">{{ $drinking }}</td>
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
