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
        <li class="active">{{ trans("Subscription") }}</li>
    </ol>
</div>
<meta name="csrf-token" content="{{ csrf_token() }}" />
<div id="page-inner">
    <!-- <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    <a href="{{URL::to('admin/subscription-plans/add-subscription')}}" class="btn btn-success btn-small  pull-right" style="margin:0;">{{ trans("Add Subscription Plan") }}</a>
                </div>
            </div>
        </div>
    </div> -->
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form','route' => 'SubscriptionPlan.index','class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
				<div class="form_row">
					<div class="form_fields ">
                    <div class="form-group">
                        {{ Form::text('plan_name',((isset($searchVariable['plan_name'])) ? $searchVariable['plan_name'] : ''), ['id' => 'plan_name', 'class' => 'form-control','placeholder'=>'Plan Name']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::select('status',['1' => 'Active', '0' => 'Inactive'],((isset($searchVariable['status'])) ? $searchVariable['status'] : ''), ['id' => 'status', 'class' => 'form-control form-control-dropdown','placeholder'=>'Status']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::text('from',((isset($searchVariable['from'])) ? $searchVariable['from'] : ''), ['id' => 'from', 'class' => 'form-control datepicker','placeholder'=>'From Date']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::text('to',((isset($searchVariable['to'])) ? $searchVariable['to'] : ''), ['id' => 'to', 'class' => 'form-control datepicker','placeholder'=>'To Date']) }}
                    </div>
					</div>
					<div class="form-action ">
                    <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                    <a href="{{Route('SubscriptionPlan.index')}}" class="btn btn-primary" style="margin-right:5px;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>
					<div class="form-action_status">
                    <!-- @can('SUBSCRIPTION_MANAGEMENT_ADD')
                    <a href="{{ Route('admin.SubscriptionPlan.add')}}" class="btn btn-success btn-small  pull-right" style="margin:0;">{{ trans("Add New Subscription") }} </a>
                    @endcan -->
                     <a href="{{ route('dropdown_exportExcel', ['name' => 'user_subscriptions']) }}" class="btn btn-success" style="margin-left:10px;">
                            <i class="fa fa-file-excel-o"></i> Export to Excel
                        </a>
					</div></div></div>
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
                    Subscription List
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover" id="tblLocations">
                            <tbody>
                                <tr >
                                    <th width="5%">
                                        S.No.
                                    </th>

                                    <th width="20%">
                                        {{
                                        link_to_route(
                                        "SubscriptionPlan.index",
                                        trans("Plan Name"),
                                        array(
                                        'sortBy' => 'plan_name',
                                        'order' => ($sortBy == 'plan_name' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'plan_name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'plan_name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                    </th>
                                    <th width="10%">
                                        {{
                                        link_to_route(
                                        "SubscriptionPlan.index",
                                        trans("Amount"),
                                        array(
                                        'sortBy' => 'price',
                                        'order' => ($sortBy == 'price' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'price' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'price' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                    </th>

                                    <th width="5%">
                                        {{
                                        link_to_route(
                                        "SubscriptionPlan.index",
                                        trans("Duration (In Days)"),
                                        array(
                                        'sortBy' => 'validity',
                                        'order' => ($sortBy == 'validity' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'validity' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'validity' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                    </th>
                                    <th width="10%">
                                        {{
                                        		link_to_route(
                                        		"SubscriptionPlan.index",
                                        		trans("Status"),
                                        		array(

                                        		'sortBy' => 'status',
                                        		'order' => ($sortBy == 'status' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'status' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'status' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>

                                    <th width="15%">
                                        {{
                                        link_to_route(
                                        "SubscriptionPlan.index",
                                        trans("Created On"),
                                        array(
                                        'sortBy' => 'created_at',
                                        'order' => ($sortBy == 'created_at' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'created_at' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'created_at' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                    </th>

                                   <th width="10%"> {{ trans("Action") }}</th>
                                </tr>

                                @php
                                $i = 1;
                                if (isset($_REQUEST['page']) && !empty($_REQUEST['page'])) {
                                $page = $_REQUEST['page'];
                                $limit = Config::get('constants.ADMIN_PAGINATION_LIMIT');
                                $i = ($page - 1) * $limit + 1;
                                }
                                @endphp
                                @if(!$result->isEmpty())
                                @foreach($result as $record)
                                <tr id="<?php echo $record->id; ?>">
                                    <td>{{ $i }}
                                        @php
                                        $i++;
                                        @endphp
                                    </td>
                                    <td>{{ ($record->plan_name) }}</td>
                                    <td> ${{ $record->price }}</td>
                                    <td>30 Days</td>
                                    <td>{!! $record->status == 1 ? '<span class="label label-success">Active</span>' : '<span class="label label-warning">Deactivated</span>' !!}</td>
                                    <td>
                                        {{ isset($record->created_at) ?  date('Y-m-d h:i:s A',strtotime($record->created_at)) : ''}}
                                    </td>
                                     
                                    <td>
                                         <!-- @can('SUBSCRIPTION_MANAGEMENT_EDIT')
                                        <a title="{{ trans('Edit') }}" href="{{URL::to('admin/subscription-plans/edit-subscription/'.$record->id)}}" class="btn btn-primary">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                        @endcan  -->

                                        @can('SUBSCRIPTION_MANAGEMENT_VIEW')
                                        <a href="{{URL::to('admin/subscription-plans/view/'.$record->id)}}" title="{{ trans('View') }}" class="btn btn-info">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        @endcan

                                        <!-- @can('SUBSCRIPTION_MANAGEMENT_CHANGE_STATUS')
                                        @if($record->status == 1)
                                        <a title="Click To Deactive" href="{{URL::to('admin/subscription-plans/update-status/'.$record->id.'/0')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
                                        @else
                                        <a title="Click To Activate" href="{{URL::to('admin/subscription-plans/update-status/'.$record->id.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
                                        @endif
                                        @endcan -->

                                    </td>
                                    
                                </tr>
                                @endforeach
                                @else
                                <tr>
                                   <td colspan="8" class="text-center"><strong>{{ "No record found!" }}</strong></td>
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
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js" integrity="sha256-lSjKY0/srUM9BE3dPm+c4fBo1dky2v27Gdjm2uoZaL0=" crossorigin="anonymous"></script>
<link rel="stylesheet" href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8.24/themes/smoothness/jquery-ui.css" />
<style type="text/css">
    .ui-sortable-helper {
		display: table;
	}
</style>
<script type="text/javascript">
	$(function () {
		var fixHelper = function(e, ui) {
			ui.children().each(function() {
				$(this).width($(this).width());
			});
			return ui;
		};
		$("#tblLocations").sortable({
			 helper: fixHelper ,
			items: 'tr:not(tr:first-child)',
			cursor: 'pointer',
			axis: 'y',
			dropOnEmpty: false,
			start: function (e, ui) {
				ui.item.addClass("selected");
			},
			stop: function (e, ui) {
				ui.item.removeClass("selected");
				/* $(this).find("tr").each(function (index) {
					if (index > 0) {
						$(this).find("td").eq(2).html(index);
					}
				}); */
				var itemOrder = $('#tblLocations').sortable("toArray");
				$.ajax({
					url: "<?php echo Route('SubscriptionPlan.index'); ?>",
					type: "POST",
					data: {'sortedOrder':JSON.stringify(itemOrder)}
				});


			},
		});
	});
</script>

@stop
