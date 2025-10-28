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
        <li><a href="{{URL::to('admin/answer-list/')}}">Answer</a></li>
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
                                    <th width="30%" height="50%" class="" colspan="2" style="font-size:14px;">Answer</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th>Question:</th>
                                    <td>{{ isset($data->question->question_text) ? $data->question->question_text:'' }}</td>
                                </tr>
                                <tr>
                                    <th>Answer:</th>
                                    <td>{{ isset($data->answer_text) ? $data->answer_text:'' }}</td>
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