@extends('admin.layouts.default_layout')
@section('content')

<?php

use Carbon\Carbon;
?>
<div class="header">
    <h1 class="page-header">
        Payment
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
        <li class="active">{{ trans("Payment") }}</li>
    </ol>
</div>
<?php
$transaction_id = (isset($searchVariable['transaction_id'])) ? $searchVariable['transaction_id'] : '';
$subscription_plan_id = (isset($searchVariable['subscription_plan_id'])) ? $searchVariable['subscription_plan_id'] : "";
?>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form','route' => 'Payments.index','class' => 'form-inline',"method"=>"get"]) }}
                    {{ Form::hidden('display') }}
<div class="form_row">
					<div class="form_fields ">
                    <div class="form-group">
                        {{ Form::text('transaction_id',$transaction_id, ['id' => 'transaction_id', 'class' => 'form-control','placeholder'=>'Transaction Id']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::select("subscription_plan_id",[null=>trans("Please select subscription plan")]+ $subscriptionPlans,$subscription_plan_id, ['class'=>'form-control']) }}
                    </div>
					</div>
					<div class="form-action ">
                    <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                    <a href="{{Route('Payments.index')}}" class="btn btn-primary" style="margin-right:5px;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>
                    @can('PAYMENT_MANAGEMENT_DOWNLOAD_CSV')
                    <a title="view" href="{{ url('admin/payments/csv?transaction_id='.$transaction_id.'&subscription_plan_id='.$subscription_plan_id.'&sortBy='.$sortBy.'&order='.$order) }}" class="btn btn-primary">Download CSV</a>
                    @endcan
                    <!-- <a href="{{ Route('admin.user_add')}}" class="btn btn-success btn-small  pull-right" style="margin:0;">{{ trans("Add New User") }} </a> -->
					</div>
				</div>
                    {{ Form::close() }}

                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <!--   Kitchen Sink -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    Payments
                </div>

                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <tbody>
                                <tr>
                                    <th class="sorting"> {{ trans("User Name") }}

                                    </th>
                                    <th>
                                        {{
                                        link_to_route(
                                        "Payments.index",
                                        trans("Transaction Id"),
                                        array(
                                        'sortBy' => 'transaction_id',
                                        'order' => ($sortBy == 'transaction_id' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'transaction_id' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'transaction_id' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                    </th>
                                    <th>
                                        {{
                                        link_to_route(
                                        "Payments.index",
                                        trans("Subscription Plans"),
                                        array(
                                        'sortBy' => 'subscription_plan_id',
                                        'order' => ($sortBy == 'subscription_plan_id' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'subscription_plan_id' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'subscription_plan_id' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                    </th>
                                    <th>
                                        {{
                                        link_to_route(
                                        "Payments.index",
                                        trans("Amount"),
                                        array(
                                        'sortBy' => 'amount',
                                        'order' => ($sortBy == 'amount' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'amount' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'amount' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                    </th>

                                    <th>
                                        {{
                                        link_to_route(
                                        "Payments.index",
                                        trans("Payment Date"),
                                        array(
                                        'sortBy' => 'created_at',
                                        'order' => ($sortBy == 'created_at' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'created_at' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'created_at' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                    </th>

                                    <th>{{ trans("Action") }}</th>
                                </tr>
                          

                                @if(!$result->isEmpty())
                                @foreach($result as $record)

                                <tr>
                                    <td>{{ !empty($record->user->full_name) ? $record->user->full_name :'' }}</td>
                                    <td>{{ $record->transaction_id}}</td>
                                    <td>{{ !empty($record->subscriptionPlans->plan_name) ? $record->subscriptionPlans->plan_name:"" }}</td>

                                    <td>{{ '$'.$record->amount}}</td>

                                    <td>{{ isset($record->created_at) ?  date('Y-m-d h:i:s A',strtotime($record->created_at)) : ''}}
                                    </td>

                                    <td>
                                        @can('PAYMENT_MANAGEMENT_VIEW')
                                        <a title="view" href="{{URL::to('admin/payments/view/'.$record->id)}}" class="btn btn-primary"><span class="fa fa-eye"></span></a>
                                        @endcan

                                    </td>
                                </tr>
                                @endforeach
                                @else
                                <tr>
                                    <td colspan="6" class="text-center"><strong>{{ "No record found!" }}</strong></td>
                                </tr>
                                @endif


                            </tbody>
                        </table>

                        <!-- pagination start -->
                        <div class="box-footer clearfix">
                            
                            @include('pagination.default', ['paginator' => $result])
                        </div>
                        <!-- pagination end -->
                    </div>
                </div>
            </div>
            <!-- End  Kitchen Sink -->
        </div>

    </div>
</div>
@stop