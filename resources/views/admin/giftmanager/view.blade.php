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
        <li><a href="{{URL::to('admin/gift-manager-list/')}}">Gift Manager</a></li>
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
                                    <th width="30%" height="50%" class="" colspan="2" style="font-size:14px;">Gift Information</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th>Gift Name:</th>
                                    <td>{{ isset($data->gift_name) ? $data->gift_name:'' }}</td>
                                </tr>

                                <tr>
                                    <th>Gift Image:</th>
                                    @if (File::exists(public_path() . "/uploads/giftmanager/thumb-" . $data->gift_image))
                                    <div class="old_img">
                                        <td><img src="{{ url('public/uploads/giftmanager/thumb-'.$data->gift_image) }}" width="50"></td>
                                    </div>
                                    @else
                                    <div class="old_img">
                                        <td><img src="{{ url("public/images/no-image.png") }}" width="50"></td>
                                    </div>
                                    @endif

                                </tr>
                                <tr>
                                    <th>Price:</th>
                                    <td>{{ isset($data->total_price_in_coin) ? $data->total_price_in_coin:'' }}</td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>{!! $data->status == 1 ? '<span class="label label-success">Active</span>' : '<span class="label label-danger">In active</span>' !!}</td>
                                </tr>
                                <tr>
                                    <th>Description:</th>
                                    <td>{{ isset($data->description) ? $data->description:'' }}</td>
                                </tr>
                                <tr>
                                    <th>Created Date:</th>
                                    <td>{{ !empty($data->created_at) ? Carbon::parse($data->created_at)->format('Y-m-d h:i:s A') : '' }}</td>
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