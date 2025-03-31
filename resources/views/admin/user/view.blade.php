@extends('admin.layouts.default_layout')
@section('content')
    <div class="header">
        <h1 class="page-header">
           
        </h1>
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
                        <table class="table table-borderless" border="0">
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
                                        {{ $data->interested_in == 1 ? 'Looking for men' : 'Looking for Women' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Open to 3 Some</th>
                                    <td>{{ $data->some3 == 1 ? 'Yes' : 'No' }}</td>
                                </tr>
                                <tr>
                                    <th>Current Partner</th>
                                    <td>{{ $data->partnerName }}</td>
                                </tr>
                                <tr>
                                    <th>3some Fantasies</th>
                                    <td>{{ $data->fantasy_sub_name }}</td>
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
                                    <th>What are you looking for?</th>
                                    <td>{{ getname('looking_for', $data->looking_for) }}</td>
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
                                    <th>Workout</th>
                                    <td>{{ userWorkouts($data->workouts_id) }}</td>
                                </tr>
                                <tr>
                                    <th>Standout Feature</th>
                                    <td>{{ userStandouts($data->standouts_id) }}</td>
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
                        <table class="table table-borderless" border="0">
                            <tbody>
                                <tr>
                                    <th>Email Address</th>
                                    <td>{{ $data->email }}</td>
                                </tr>
                                <tr>
                                    <th>Country</th>
                                    <td>{{ getname('connect_countrys', $data->country) }}</td>
                                </tr>
                                <tr>
                                    <th>Nationality</th>
                                    <td>{{ getname('nationalities', $data->nationality) }}</td>
                                </tr>
                                <tr>
                                    <th>Interested Nationality</th>
                                    <td>{{ userNationality_with_interest($data->nationality_with_interest) }}</td>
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
                                    <td><?php  if($data->is_verified) { echo "Verified/Subscribed"; } else { echo "Not Verified /Un-Subscribed"; } ?></td>
                                </tr>
								<tr>
                                    <th>Subscription Plan</th>
                                    <td><?php  if($data->is_verified) { echo $data->subscription_plan_name; } else { echo "N/A"; } ?></td>
                                </tr>
								<tr>
                                    <th>Subscription Plan Expiry Date</th>
                                    <td><?php  if($data->is_verified) { echo date("Y-m-d",strtotime($data->expire_date)); } else { echo "N/A"; } ?></td>
                                </tr>
								<tr>
                                    <th>Subscription Description</th>
                                    <td><?php  if($data->is_verified) { echo $data->subscription_plan_desc; } else { echo "N/A"; } ?></td>
                                </tr>
								<tr>
                                    <th>Notification Receiving</th>
                                    <td><?php  if($data->notification_status) { echo "Yes"; } else { echo "No"; } ?></td>
                                </tr>	
                                <tr>
                                    <th>Profile Image</th>
                                    <td>
                                        @foreach (getUserPhoto($data->id,'0','1') as $photo)
                                        {{-- @if (file_exists($photo->image))--}}
                                                <a href="{{ $photo->image }}" target="_blank">
                                                    <img src="{{ $photo->thumb }}" alt="photo">
                                                </a>
                                                {{-- @else
                                                <img width="100px" src="{{ url('public/images/no-image.png') }}"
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
                                                    <img src="{{ $photo->thumb }}" alt="photo">
                                                </a>
                                                {{--@else
                                                <img width="100px" src="{{ url('public/images/no-image.png') }}"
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
        {{-- <div class="row">
            <div class="col-xs-12">
                <div class="panel panel-default">
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover">
                                <thead>
                                    <tr style="background-color:#f5eceb; color:white;">
                                        <th width="30%" height="50%" class="" colspan="2"
                                            style="font-size:14px;">PROFILE INFORMATION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($data->image){ ?>
                                    <tr>
                                        <th width="30%" class="">Photo:</th>
                                        <td data-th='Full Name' class="txtFntSze">
                                            <img src="{{ url('public/uploads/users/' . $data->image) }}" width="100px">
                                        </td>
                                    </tr>
                                    <?php } ?>

                                    <tr>
                                        <th width="30%" class="">Name:</th>
                                        <td data-th='Full Name' class="txtFntSze">
                                            {{ isset($data->full_name) ? $data->full_name : '' }}</td>
                                    </tr>
                                    <tr>
                                        <th width="30%" class="">Phone Number:</th>
                                        <td data-th='phone_number' class="txtFntSze">
                                            {{ isset($data->phone_number) ? $data->phone_number : '' }}</td>
                                    </tr>
                                    <tr>
                                        <th width="30%" class="">Gender:</th>
                                        <td data-th='gender' class="txtFntSze">{{ $data->gender == 1 ? 'Male' : 'Female' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th width="30%" class="">Interested In:</th>
                                        <td data-th='gender' class="txtFntSze">
                                            {{ $data->interested_in == 1 ? 'Looking for men' : 'Looking for women' }}</td>
                                    </tr>
                                    <tr>
                                        <th width="30%" class="">Height:</th>
                                        <td data-th='gender' class="txtFntSze">
                                            {{ $data->height_type . ' ' . $data->height }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th width="30%" class="">Body Types:</th>
                                        <td data-th='body_types' class="txtFntSze">{{ $body_types }}</td>
                                    </tr>
                                    <tr>
                                        <th width="30%" class="">Religions:</th>
                                        <td data-th='religions' class="txtFntSze">{{ $religions }}</td>
                                    </tr>
                                    <tr>
                                        <th width="30%" class="">Looking For:</th>
                                        <td data-th='looking_for' class="txtFntSze">{{ $looking_for }}</td>
                                    </tr>
                                    @if (count($photo) > 0)
                                        <tr>
                                            <th width="30%" class="">Public Photo:</th>
                                            <td data-th='looking_for' class="txtFntSze">
                                                <ul>
                                                    @foreach ($photo as $pic)
                                                        <li><img src="{{ $pic->thumb }}" wirh="100px"></li>
                                                    @endforeach
                                                </ul>

                                            </td>
                                        </tr>
                                    @endif
                                    @if (count($privatePhoto) > 0)
                                        <tr>
                                            <th width="30%" class="">Private Photo:</th>
                                            <td data-th='looking_for' class="txtFntSze">
                                                <ul>
                                                    @foreach ($privatePhoto as $pic1)
                                                        <li><img src="{{ $pic1->thumb }}" wirh="100px"></li>
                                                    @endforeach
                                                </ul>

                                            </td>
                                        </tr>
                                    @endif
                                </tbody>


                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div> --}}
    </div>
@stop
