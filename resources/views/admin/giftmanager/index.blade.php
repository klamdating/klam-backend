@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
	<h1 class="page-header">

	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active">Gift </li>
	</ol>
</div>
<div id="page-inner">
	<div class="row">
		<div class="col-xs-12">
			<div class="panel panel-default">
				<div class="panel-body">
					{{ Form::open(['role' => 'form','route' => 'admin.GiftManagerlist','class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
					{{ Form::hidden('display') }}
					<div class="form_row">
					<div class="form_fields ">
					<div class="form-group">
						{{ Form::text('gift_name',((isset($searchVariable['gift_name'])) ? $searchVariable['gift_name'] : ''), ['id' => 'gift_name', 'class' => 'form-control','placeholder'=>'Gift Name']) }}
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
					<a href="{{Route('admin.GiftManagerlist')}}" class="btn btn-primary" style="margin-right:5px;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>
					@can('GIFT_MANAGEMENT_PURCHASE_LIST')
					<a href="{{Route('admin.GiftManager.purchaselist')}}" class="btn btn-primary" style="margin-right:5px;"><i class='fa-solid fa-rectangle-barcode'></i> {{ trans("Purchase List") }}</a>
					@endcan
					<div class="form-action_status">
					@can('GIFT_MANAGEMENT_ADD')
					<a href="{{ Route('admin.GiftManager.add')}}" class="btn btn-success btn-small  pull-right" style="margin:0;">{{ trans("Add New Gift") }} </a>
					@endcan
					</div>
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
					Gift List
				</div>
				<div class="panel-body">
					<div class="table-responsive">
						<table class="table table-striped table-bordered table-hover">
							<tbody>
								<tr>
									<th>
										S.No.
									</th>
									<th width="20%">
										{{
                                        		link_to_route(
                                        		"admin.GiftManagerlist",
                                        		trans("Gift Name"),
                                        		array(
                                        		'sortBy' => 'gift_name',
                                        		'order' => ($sortBy == 'gift_name' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'gift_name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'gift_name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
									</th>


									<th>Image</th>
									<th>
										{{
                                        		link_to_route(
                                        		"admin.GiftManagerlist",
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

									<th>
										{{
                                        		link_to_route(
                                        		"admin.GiftManagerlist",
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
									<th>
										{{
                                        		link_to_route(
                                        		"admin.GiftManagerlist",
                                        		trans("Number of coins"),
                                        		array(
                                        		'sortBy' => 'total_price_in_coin',
                                        		'order' => ($sortBy == 'total_price_in_coin' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'total_price_in_coin' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'total_price_in_coin' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
									</th>
									

									<th>
										Action
									</th>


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
								@foreach($result as $key => $record)

								<tr>
									<td>{{ $i }}
										@php
										$i++;
										@endphp
									</td>
									<td>
										{{ ($record->gift_name) }}
									</td>
									<td>
										@if (File::exists(public_path() . "/uploads/giftmanager/thumb-" . $record->gift_image))
										<img src="{{ url("public/uploads/giftmanager/thumb-".$record->gift_image) }}" width="50">
										@else
										<img src="{{ url("public/images/no-image.png") }}" width="50">
										@endif
									</td>
									<td>
										@if($record->status ==1)
										<span class="label label-success">{{ trans("Activated") }}</span>
										@else
										<span class="label label-warning">{{ trans("Deactivated") }}</span>
										@endif
									</td>
									<td>
										{{ date('Y-m-d h:i:s A',strtotime($record->created_at)) }}

									</td>
									<td>
										{{ $record->total_price_in_coin }}

									</td>
									
									<td>
										@can('GIFT_MANAGEMENT_EDIT')
										<a title="{{ trans('Edit') }}" href="{{URL::to('admin/gift-manager-list/edit/'.$record->id)}}" class="btn btn-primary">
											<i class="fa fa-pencil"></i>
										</a>
										@endcan
										@can('GIFT_MANAGEMENT_VIEW')
										<a title="{{ trans('View') }}" href="{{URL::to('admin/gift-manager-list/'.$record->id)}}" class="btn btn-warning">
											<i class="fa fa-eye"></i>
										</a>
										@endcan
										<!-- <a title="{{ trans('Delete') }}" href="{{URL::to('admin/gift-manager-list/'.$record->id)}}" class="btn btn-warning">
                                    			<i class="fa fa-eye"></i>
                                    		</a> -->
<!--
										@can('GIFT_MANAGEMENT_DELETE')
										<a onclick="return confirm('Are you sure?')" title="{{ trans('Delete') }}" href="{{ URL::to('admin/gift-manager-list/delete/'.$record->id) }}" class="delete_any_item btn btn-danger">
											<i class="fa fa-trash-o"></i>
										</a>
										@endcan -->

										@can('GIFT_MANAGEMENT_CHANGE_STATUS')
										@if($record->status == 1)
										<a title="Click To Deactive Status" href="{{URL::to('admin/gift-manager-list/status/'.$record->id.'/0')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
										@else
										<a title="Click To Active Status" href="{{URL::to('admin/gift-manager-list/status/'.$record->id.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
										@endif
										@endcan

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




@stop