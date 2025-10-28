@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
	<h1 class="page-header">

	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active">Support</li>
	</ol>
</div>
<div id="page-inner">
	<div class="row">
		<div class="col-xs-12">
			<div class="panel panel-default">
				<div class="panel-body">
					{{ Form::open(['role' => 'form','route' => 'admin.Supportlist','class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
					{{ Form::hidden('display') }}
					<div class="form_row">
					<div class="form_fields ">
					<div class="form-group">
						{{ Form::text('name',((isset($searchVariable['name'])) ? $searchVariable['name'] : ''), ['id' => 'name', 'class' => 'form-control','placeholder'=>'Search by Name, Phone Number, Email','size'=>'30', 'style'=>'min-width: 290px;']) }}
					</div>

					<div class="form-group">
						{{ Form::text('from',((isset($searchVariable['from'])) ? $searchVariable['from'] : ''), ['id' => 'from', 'class' => 'form-control datepicker','placeholder'=>'From Date']) }}
					</div>

					<div class="form-group">
						{{ Form::text('to',((isset($searchVariable['to'])) ? $searchVariable['to'] : ''), ['id' => 'to', 'class' => 'form-control datepicker','placeholder'=>'To Date']) }}
					</div>

					<div class="form-group">
						{{ Form::select('status',['1' => 'Not Replied', '2' => 'Replied','' => 'All'],((isset($searchVariable['status'])) ? $searchVariable['status'] : ''), ['id' => 'status', 'class' => 'form-control form-control-dropdown','placeholder'=>'Status']) }}
					</div>
					</div>
					<div class="form-action ">
					<button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
					<a href="{{Route('admin.Supportlist')}}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>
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
					Support List
				</div>
				<div class="panel-body">
					<div class="table-responsive">
						<table class="table table-striped table-bordered table-hover">
							<tbody>
								<tr>
									<th>
										S.No.
									</th>
									<th>
										{{
                                        		link_to_route(
                                        		"admin.Supportlist",
                                        		trans("Ticket Id"),
                                        		array(
                                        		'sortBy' => 'id',
                                        		'order' => ($sortBy == 'id' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'id' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'id' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
									</th>
									<th>
										{{
                                        		link_to_route(
                                        		"admin.Supportlist",
                                        		trans("Name"),
                                        		array(
                                        		'sortBy' => 'users.full_name',
                                        		'order' => ($sortBy == 'users.full_name' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'users.full_name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'users.full_name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
									</th>
									<th>
										{{
                                        		link_to_route(
                                        		"admin.Supportlist",
                                        		trans("Email"),
                                        		array(
                                        		'sortBy' => 'users.email',
                                        		'order' => ($sortBy == 'users.email' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'users.email' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'users.email' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
									</th>
									<th>
										Phone Number
									</th>
									<th>Description</th>

									<th>
										{{
                                        		link_to_route(
                                        		"admin.Supportlist",
                                        		trans("Created On"),
                                        		array(

                                        		'sortBy' => 'supports.created_at',
                                        		'order' => ($sortBy == 'supports.created_at' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'supports.created_at' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'supports.created_at' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
									</th>

									<th>
										{{
                                        		link_to_route(
                                        		"admin.Supportlist",
                                        		trans("Updated On"),
                                        		array(

                                        		'sortBy' => 'supports.updated_at',
                                        		'order' => ($sortBy == 'supports.updated_at' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'supports.updated_at' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'supports.updated_at' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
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
									<td> {{ $i }}
										@php
										$i++;
										@endphp
									</td>
									<td>
										{{ $record->id }}

									</td>
									<td>
										{{ isset($record->user->full_name) ? ($record->user->full_name) :'' }}
									</td>
									<td>
										{{ isset($record->user->email) ? ($record->user->email) :'' }}
									</td>
									<td>
										{{ isset($record->user->phone_number) ? ($record->user->phone_number) :'' }}
									</td>
									<td>
										{{ ($record->decription) }}
									</td>
									<td>
										{{ date('Y-m-d h:i:s A',strtotime($record->created_at)) }}

									</td>
									<td>
										{{ date('Y-m-d h:i:s A',strtotime($record->updated_at)) }}

									</td>
									<td>
										@if($record->status == 2)
										<a class="btn btn-success" href="#"><i class="fa fa-reply" title="Replied">  </i></a>
										
										@else
										@can('SUPPORT_MANAGEMENT_REPLY')
										<a title="{{ trans('Reply') }}" href="{{URL::to('admin/support-list/get/'.$record->id)}}" class="btn btn-primary">
											<i class="fa fa-reply"></i>
										</a>
										@endcan
										@endif
										<a href="{{ route('admin.support.history', $record->id) }}" class="btn btn-primary">
												<i class="fa fa-eye" title="View History"></i>
										</a>
									</td>
								</tr>
								@endforeach
								@else
								<tr>
									<td colspan="9" class="text-center"><strong>{{ "No record found!" }}</strong></td>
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
