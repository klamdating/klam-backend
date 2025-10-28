@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
	<h1 class="page-header">

	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active">{{ ucwords('interest') }}</li>
	</ol>
</div>
<section id="page-inner">
	<!-- /.row -->

	<div class="row">
		<div class="col-xs-12">
			<div class="panel panel-default">

				<div class="panel-body">
					{!! Form::open(['method' => 'get','role' => 'form','class' => 'form-inline']) !!}
					{{ Form::hidden('display') }}
					<div class="form_row">
					<div class="form_fields ">
					<div class="form-group">
						{{ Form::text('name',((isset($searchVariable['name'])) ? $searchVariable['name'] : ''), ['class' => ' form-control','placeholder'=>'Name','onSubmit'=>'return checkDate();']) }}
					</div>

					<div class="form-group">
						{{ Form::select('status',['1' => 'Active', '2' => 'Inactive'],((isset($searchVariable['status'])) ? $searchVariable['status'] : ''), ['id' => 'status', 'class' => 'form-control form-control-dropdown','placeholder'=>'Status']) }}
					</div>

					<div class="form-group">
						{{ Form::text('from',((isset($searchVariable['from'])) ? $searchVariable['from'] : ''), ['id' => 'from', 'class' => 'form-control datepicker','placeholder'=>'From Date']) }}
					</div>

					<div class="form-group">
						{{ Form::text('to',((isset($searchVariable['to'])) ? $searchVariable['to'] : ''), ['id' => 'to', 'class' => 'form-control datepicker','placeholder'=>'To Date']) }}
					</div>
					</div>
					<div class="form-action ">
					<button class="btn btn-primary" type="submit">{{ trans('Search') }}</button>
					<!-- <a href="{{ url('/admin/dropdown/interestList/') }}" class="btn btn-primary"><i class="fa fa-refresh"></i> {{ trans("Reset") }}{!! Form::close() !!} @can('INTEREST_ADD')
						<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/interestAdd/') }}"> Add {{ ucwords('interest') }}</a>
						@endcan -->

					<a href="{{ url('/admin/dropdown/interestList/') }}" class="btn btn-primary">
						<i class="fa fa-refresh"></i> {{ trans("Reset") }}
					</a>
					<div class="form-action_status">
					@can('INTEREST_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/interestAdd/') }}">
						Add New {{ ucwords('interest') }}
					</a>
					@endcan
					</div></div>
					</div>
					{{ Form::close() }}
				</div>
			</div>
		</div>
	</div>

	<div class="row">
		<div class="col-md-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<div class="card-title">
						<div class="title">{{ ucwords('interest List') }}</div>
					</div>
				</div>
				<div class="panel-body">
					<div class="table-responsive">
						<table class="table table-striped table-bordered table-hover">
							<tr>
								<th> S.No.</th>
								<th width="20%">{{
                                        		link_to_route(
                                        		"interestList",
                                        		trans("Name"),
                                        		array(
                                        		'sortBy' => 'name',
                                        		'order' => ($sortBy == 'name' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}</th>
								<th width="20%">Image</th>
								<th width="15%">{{
                                        		link_to_route(
                                        		"interestList",
                                        		trans("Status"),
                                        		array(

                                        		'sortBy' => 'status',
                                        		'order' => ($sortBy == 'status' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'status' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'status' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}</th>
								<th width="15%">
								 {{
                                        link_to_route(
                                        "interestList",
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
								<th width="20%">Action</th>
							</tr>
							@if(isset($result) && !$result->isEmpty())
							<?php $count = 1; ?>
							@php
							$i = 1;
							if (isset($_REQUEST['page']) && !empty($_REQUEST['page'])) {
							$page = $_REQUEST['page'];
							$limit = Config::get('constants.ADMIN_PAGINATION_LIMIT');
							$i = ($page - 1) * $limit + 1;
							}
							@endphp
							@foreach($result as $key=>$value)
							<tr>
								<td>{{ $i }}
									@php
									$i++;
									@endphp
								</td>

								<td>{{ isset($value->name) ? ($value->name) : ''}}</td>
								<td>
									@if (File::exists(public_path() . "/uploads/interests/thumb-" . $value->image))
									<img src="{{ url('public/uploads/interests/thumb-'.$value->image) }}" width="50">
									@else
									<img src="{{ url("public/images/no-image.png") }}" width="50">
									@endif
								</td>
								<td>
									@if($value->status ==1)
									<span class="label label-success">{{ trans("Activated") }}</span>
									@else
									<span class="label label-warning">{{ trans("Deactivated") }}</span>
									@endif
								</td>
								<td>{{ isset($value->created_at) ?  date('Y-m-d h:i:s A',strtotime($value->created_at)) : ''}}</td>
								<td>
									@can('INTEREST_EDIT')
									<a href="{{ url('admin/dropdown/interestEdit/'.$value->id)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									<!--<a onclick="return confirm('Are you sure?')" href="{{ url('admin/dropdown/interestDelete/'.$value->id)}}" title="Edit" class="btn btn-danger"><i class="fa fa-trash-o"></i></a> -->
									@can('INTEREST_CHANGE_STATUS')
									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/interestStatus/'.$value->id.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/interestStatus/'.$value->id.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif
									@endcan
								</td>
							</tr>
							<?php $count++;  ?>
							@endforeach
							@else
							<tr>
								<td colspan="6" class="text-center"><strong>{{ "No record found!" }}</strong></td>
							</tr>
							@endif
						</table>
						<div class="box-footer clearfix">
                                    @include('pagination.default', ['paginator' => $result])
                        </div> 
					</div>
				</div><!-- /.panel-body -->
			</div><!-- /.panel panel-default -->
		</div>
	</div>
</section>


@endsection
