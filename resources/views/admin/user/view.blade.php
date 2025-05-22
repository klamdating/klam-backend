@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
<ol class="breadcrumb">
<li><a href="{{ URL::to('admin/dashboard') }}">Home</a></li>
<li><a href="{{ route('admin.listUsers') }}">User</a></li>
<li class="active">{{ trans('View') }}</li>
</ol>
</div>
<style>
.table>tbody>tr>td,
.table>tbody>tr>th,
.table>tfoot>tr>td,
.table>tfoot>tr>th,
.table>thead>tr>td,
.table>thead>tr>th {
border: none !important;
}

th,
td {
padding-top: 10px !important;
padding-bottom: 20px !important;
padding-left: 30px !important;
padding-right: 40px !important;
}
</style>
<div id="page-inner">
<div class="row">
<div class="col-xs-12">
<div class="panel panel-default">
<div class="panel-body">
<div class="col-lg-6">
<table class="table table-borderless" border="0" aria-describedby="mydesc">
<tbody>
<tr>
<th>Name</th>
<td>{{ $data->full_name }}</td>
</tr>
<tr>
<th>Phone Number</th>
<td>+{{ $data->phone_number }}</td>
</tr>
<tr>
<th>DOB</th>
<td>{{ $data->dob }}</td>
</tr>
<tr>
<th>Gender</th>
<td>{{ $data->gender == 1 ? 'Male' : 'Female' }}</td>
</tr>
<tr>
<th>Looking for</th>
<td>
{{ getname('genders', $data->interested_in) }}
</td>
</tr>

<tr>
<th>Ethnicity </th>
<td>
{{ getname('ethnicitys', $data->ethnicity_status) }}
</td>
</tr>

<tr>
<th>Current Partner</th>
<td>{{ $data->partnerName?$data->partnerName:'N/A' }}</td>
</tr>
<tr>
<th>Height</th>
<td>{{ $data->height }}</td>
</tr>
<tr>
<th>Body Type</th>
<td>{{ getname('body_types', $data->body_types) }}</td>
</tr>
<tr>
<th>Religion</th>
<td>
{{-- $religions --}}
{{ getname('religions', $data->religions) }}
</td>
</tr>
<tr>
<th>Lifestyle Choices</th>
<td>{{ getname('lifestyle_choices', $data->lifestyle_choices) }}</td>
</tr>
<tr>
<th>Drinking</th>
<td>{{ getname('drinking', $data->drinking) }}</td>
</tr>

<tr>
<th>Interest</th>
<td>{{ userInterests($data->interests_id) }}</td>
</tr>
<tr>
<th>Bio</th>
<td>{{ $data->about_me }}</td>
</tr>
</tbody>
</table>
</div>
<div class="col-lg-6">
<table class="table table-borderless" border="0" aria-describedby="mydesc">
<tbody>
<tr>
<th>Email Address</th>
<td>{{ $data->email }}</td>
</tr>
<tr>
<th>Country</th>
<td>{{ getname('connect_countrys', $data->country) }}</td>
</tr>

{{--<tr>
<th>Subscription Type</th>
<td>{{ $data->subscription_plan == 0 ? 'Free' : 'Paid' }}</td>
</tr>
<tr>
<th>Subscription Plan</th>
<td>{{ $data->subscription_plan_name }}</td>
</tr>
<tr>
<th>Subscription Duration</th>
<td>{{ $data->subscription_plan_validity }} Days</td>
</tr>--}}
<tr>
<th>Created On</th>
<td>{{ $data->created_at->format('Y-m-d h:i:s A') }}</td>
</tr>
<tr>
<th>Verified / Subscription Status</th>
<td><?php  if ($data->is_verified) {
    echo "Verified/Subscribed";
    } else { echo "Not Verified /Un-Subscribed"; } ?></td>
</tr>
<tr>
<th>Subscription Plan</th>
<td><?php  if ($data->is_verified) {
     echo $data->subscription_plan_name;
     } else { echo "N/A";  } ?></td>
</tr>
<tr>
<th>Subscription Plan Expiry Date</th>
<td><?php  if ($data->is_verified) {
     echo date("Y-m-d",strtotime($data->expire_date));
     } else { echo "N/A";  } ?></td>
</tr>
<tr>
<th>Subscription Description</th>
<td><?php  if ($data->is_verified) {
     echo $data->subscription_plan_desc;
     } else { echo "N/A";  } ?></td>
</tr>
<tr>
<th>Notification Receiving</th>
<td><?php  if ($data->notification_status) { echo "Yes"; } else { echo "No"; } ?></td>
</tr>
<tr>
<th>Profile Image</th>
<td>
@foreach (getUserPhoto($data->id,'0','1') as $photo)
{{-- @if (file_exists($photo->image))--}}
<a href="{{ $photo->image }}" target="_blank">
<img alt="f" src="{{ $photo->thumb }}" alt="photo">
</a>
{{-- @else
<img alt="dgg" width="100px" src="{{ url('public/images/no-image.png') }}"
alt="no-image">
@endif--}}
@endforeach
</td>
</tr>
<tr>
<th>Other Images</th>
<td>
@foreach (getUserPhoto($data->id,'0','0') as $photo)
{{--@if (file_exists($photo->image))--}}
<a href="{{ $photo->image }}" target="_blank">
<img alt="ffd" src="{{ $photo->thumb }}" alt="photo">
</a>
{{--@else
<img alt="ff" width="100px" src="{{ url('public/images/no-image.png') }}"
alt="no-image">
@endif--}}
@endforeach
</td>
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
