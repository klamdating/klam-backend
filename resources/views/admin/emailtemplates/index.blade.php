@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
	<h1 class="page-header">

	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active">Email Template</li>
	</ol>
</div>
<section id="page-inner">
	<!-- /.row -->
	<div class="row">
		<div class="col-md-12">
			<div class="panel panel-default">
				
				
				
				<div class="panel-body">
                    {{ Form::open(['role' => 'form','route' => "EmailTemplate.index",'class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
					<div class="form_row">
					<div class="form_fields ">
                    <div class="form-group">
                        {{ Form::text('name',((isset($searchVariable['name'])) ? $searchVariable['name'] : ''), ['class' => 'form-control' , 'placeholder' => 'Name']) }}
                    </div>

                   
					</div>
					<div class="form-action ">
                    <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                    <a href="{{ route('EmailTemplate.index') }}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>
					</div></div>	
                    {{ Form::close() }}

                </div>
				
				
			</div>
		</div>
		<div class="col-md-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<div class="card-title">
						<div class="title">Email Template List</div>
					</div>
				</div>
				<div class="panel-body">
					<div class="table-responsive">
						<table class="table table-striped table-bordered table-hover">
							<tr>
								<th>S.No.</th>
								<th width="25%">{{
									link_to_route(
									"EmailTemplate.index",
									'Name',
									array(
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
									"EmailTemplate.index",
									'Subject',
									array(
									'sortBy' => 'subject',
									'order' => ($sortBy == 'subject' && $order == 'desc') ? 'asc' : 'desc',
									$query_string
									),
									array('class' => (($sortBy == 'subject' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'subject' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
									)
									}}
								</th>
								<th width="25%">{{
										link_to_route(
										"EmailTemplate.index",
										'Created On',
										array(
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
									@endphp
								</td>
								<td>{{ isset($value->name) ? ($value->name) : ''}}</td>
								<td>{{ isset($value->subject) ? ($value->subject) : ''}}</td>
								<td>{{ isset($value->created_at) ?  date('Y-m-d h:i:s A',strtotime($value->created_at)) : ''}}</td>
								<td>
									@can('EMAIL_TEMPLATE_MANGER_EDIT')
									<a href="{{ url('admin/email-manager/edit-template/'.$value->id)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
									@endcan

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