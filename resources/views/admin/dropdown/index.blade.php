@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
	<h1 class="page-header">

	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active">{{ ucwords(str_replace("_", " ", Str::singular($type))) }}</li>
	</ol>
</div>
<section id="page-inner">
	<!-- /.row -->
	<div class="row">
		<div class="col-md-12">
			<div class="panel panel-default">

				<div class="panel-body">
					{!! Form::open(['method' => 'get','role' => 'form','class' => 'form-inline','onSubmit'=>'return checkDate();']) !!}
					{{ Form::hidden('display') }}
					<div class="form_row">
					<div class="form_fields ">
					<div class="form-group">
						{{ Form::text('name',((isset($searchVariable['name'])) ? $searchVariable['name'] : ''), ['class' => ' form-control','placeholder'=>'Name']) }}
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
					<a href="{{ url('/admin/dropdown/index/'.$type) }}" class="btn btn-primary"><i class="fa fa-refresh"></i> {{ trans("Reset") }}</a>

					<div class="form-action_status">
						<a href="{{ route('dropdown_exportExcel', ['name' => $type]) }}" class="btn btn-success">
								<i class="fa fa-file-excel-o"></i> Export to Excel
							</a>
					@if($type == "body_types")
					@can('BODY_TYPE_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif

					@if($type == "drinking")
					@can('DRINKING_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif

					@if($type == "specializations")
					@can('SPECIALIZATION_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif

					@if($type == "dietarys")
					@can('DIETARY_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif

					@if($type == "questions")
					@can('QUESTION_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif


					@if($type == "genders")
					@can('GENDER_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif
					@if($type == "ethnicitys")
					@can('ETHNICITY_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif


					@if($type == "lifestyle_choices")
					@can('LIFESTYLE_CHOICES_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif


					@if($type == "looking_for")
					@can('LOOKING_FOR_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif



					@if($type == "religions")
					@can('RELIGION_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif




					@if($type == "workouts")
					@can('WORKOUT_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif



					@if($type == "partner")
					@can('PARTNER_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif

					@if($type == "languages")
					@can('LANGUAGE_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif

					@if($type == "fantasy")
					@can('3SOME_FANTASIES_ADD')
					<a class="btn btn-success pull-right" href="{{ url('/admin/dropdown/add/'.$type) }}"> Add {{ ucwords(str_replace("_", " ", Str::singular($type))) }}</a>
					@endcan
					@endif
					</div>
					</div></div>
					{!! Form::close() !!}
				</div>
			</div>
		</div>
		<div class="col-md-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<div class="card-title">
						<div class="title">{{ ucwords(str_replace('_', ' ', 
    $type === 'ethnicitys' ? 'ethnicities' : 
    ($type === 'looking_for' ? 'looking_for' : Str::plural($type))
)) }} List
</div>
					</div>
				</div>
				<div class="panel-body">
					<div class="table-responsive">
						<table class="table table-striped table-bordered table-hover">
							<tr>
								<th>S.No.</th>
								<th width="25%">
                                    {{
                                        link_to_route(
                                        "dropdown_index",
                                        trans("Name"),

                                        array(
                                        'name'=>   $type,
                                        'sortBy' => 'name',
                                        'order' => ($sortBy == 'name' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}

                                </th>
								<th width="25%">{{
                                    link_to_route(
                                    "dropdown_index",
                                    trans("Status"),
                                    array(
                                    'name'=>   $type,
                                    'sortBy' => 'status',
                                    'order' => ($sortBy == 'status' && $order == 'desc') ? 'asc' : 'desc',
                                    $query_string
                                    ),
                                    array('class' => (($sortBy == 'status' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'status' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                    )
                                }}</th>
								<th width="25%">
								 {{
                                        link_to_route(
                                        "dropdown_index",
                                        trans("Created On"),

                                        array(
                                        'name'=>   $type,
                                        'sortBy' => 'created_at',
                                        'order' => ($sortBy == 'created_at' && $order == 'desc') ? 'asc' : 'desc',
                                        $query_string
                                        ),
                                        array('class' => (($sortBy == 'created_at' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'created_at' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
								</th>
								<th width="30%">Action</th>
							</tr>
							@php
							$i = 1;
							if (isset($_REQUEST['page']) && !empty($_REQUEST['page'])) {
							$page = $_REQUEST['page'];
							$limit = Config::get('constants.ADMIN_PAGINATION_LIMIT');
							$i = ($page - 1) * $limit + 1;
							}
							@endphp
							@if(isset($result) && !$result->isEmpty())
							<?php $count = 1; ?>
							@foreach($result as $key=>$value)
							<tr>
								<td>{{ $i }}
									@php
									$i++;
									@endphp</td>
								<td>{{ isset($value->name) ? ($value->name) : ''}}</td>
								<td>
									@if($value->status ==1)
									<span class="label label-success">{{ trans("Activated") }}</span>
									@else
									<span class="label label-warning">{{ trans("Deactivated") }}</span>
									@endif
								</td>
								<td>{{ isset($value->created_at) ?  date('Y-m-d h:i:s A',strtotime($value->created_at)) : ''}}</td>
								<td>

									@if($type == "body_types")
									@can('BODY_TYPE_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif

									@if($type == "drinking")
									@can('DRINKING_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif

									@if($type == "dietarys")
									@can('DIETARY_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif

									@if($type == "specializations")
									@can('SPECIALIZATION_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif

									@if($type == "questions")
									@can('QUESTION_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif


									@if($type == "lifestyle_choices")
									@can('LIFESTYLE_CHOICES_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif

									@if($type == "looking_for")
									@can('LOOKING_FOR_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif


									@if($type == "religions")
									@can('RELIGION_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif


									@if($type == "workouts")
									@can('WORKOUT_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif


									@if($type == "partner")
									@can('PARTNER_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif


									@if($type == "genders")
									@can('GENDER_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif
									@if($type == "languages")
									@can('LANGUAGE_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif

									@if($type == "ethnicitys")
									@can('ETHNICITY_EDIT')
									<a href="{{ url('admin/dropdown/edit/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan
									@endif

									@if($type == "languages")
									@can('LANGUAGE_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif




									<!--<a onclick="return confirm('Are you sure?')" href="{{ url('admin/dropdown/delete/'.$value->id.'/'.$type)}}" title="Edit" class="btn btn-danger"><i class="fa fa-trash-o"></i></a>-->

									@if($type == "body_types")
									@can('BODY_TYPE_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif


									@if($type == "drinking")
									@can('DRINKING_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif

									@if($type == "dietarys")
									@can('DIETARY_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif

									@if($type == "specializations")
									@can('SPECIALIZATION_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif


									@if($type == "questions")
									@can('QUESTION_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif



									@if($type == "lifestyle_choices")
									@can('LIFESTYLE_CHOICES_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif





									@if($type == "looking_for")
									@can('LOOKING_FOR_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif


									@if($type == "religions")
									@can('RELIGION_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif


									@if($type == "workouts")
									@can('WORKOUT_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif


									@if($type == "partner")
									@can('PARTNER_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif


									@if($type == "genders")
									@can('GENDER_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif

									@if($type == "ethnicitys")
									@can('ETHNICITY_CHANGE_STATUS')

									@if($value->status == 1)
									<a title="Click To Deactive Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/2')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
									@else
									<a title="Click To Active Status" href="{{url('admin/dropdown/status/'.$value->id.'/'.$type.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
									@endif

									@endcan
									@endif


								</td>
							</tr>
							<?php $count++;  ?>
							@endforeach
							@else
							<tr>
								<td colspan="5" class="text-center"><strong>{{ "No record found!" }}</strong></td>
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
