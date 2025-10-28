@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
	<h1 class="page-header">
		Complaints <small>List</small>
	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active">Complaints</li>
	</ol>
</div>
<div id="page-inner">
	<div class="row">
		<div class="col-xs-12">
			<div class="panel panel-default">
                <div class="panel-body">
                	{{ Form::open(['role' => 'form','route' => 'Reports.index','class' => 'form-inline',"method"=>"get"]) }}
                	{{ Form::hidden('display') }}

                    <div class="form-group">
                    {{ Form::text('full_name',((isset($searchVariable['full_name'])) ? $searchVariable['full_name'] : ''), ['id' => 'full_name', 'class' => 'form-control','placeholder'=>'Search By Name']) }}
					</div>
                	<button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                	<a href="{{Route('Reports.index')}}"  class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>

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
                    				Users
                    			</div>
                    			<div class="panel-body">
                    				<div class="table-responsive">
                    					<table class="table table-striped table-bordered table-hover">
                    						<thead>
                                        <tr>
                                        <th>
                                            {{
                                                link_to_route(
                                                "Reports.index",
                                                trans("Id"),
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
                                        		"Reports.index",
                                        		trans("From Name"),
                                        		array(
                                        		'sortBy' => 'from_name',
                                        		'order' => ($sortBy == 'from_name' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'from_name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'from_name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                        </th>

                                        <th>
                                        	{{
                                        		link_to_route(
                                        		"Reports.index",
                                        		trans("To Name"),
                                        		array(
                                        		'sortBy' => 'to_name',
                                        		'order' => ($sortBy == 'to_name' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'to_name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'to_name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                        </th>

                                        <th>
                                        	{{
                                        		link_to_route(
                                        		"Reports.index",
                                        		trans("Message"),
                                        		array(

                                        		'sortBy' => 'msg',
                                        		'order' => ($sortBy == 'msg' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'msg' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'msg' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                        </th>

                                        <th>
                                        	{{
                                        		link_to_route(
                                        		"Reports.index",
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
                                        	Action
                                        </th>


                                    </tr>
                                </thead>
                                <tbody>
									<!-- @php pr($result);   @endphp -->

                                    @if(!$result->isEmpty())
                                    @foreach($result as $key => $record)

                                    <tr>
                                        <td>{{ $record->id }}</td>
                                    	<td>
                                    		{{ $record->from_name }}
                                    	</td>

                                    	<td>
                                    		{{ $record->to_name }}
                                    	</td>
                                    	<td>
                                    		{{ $record->msg }}
                                    	</td>
										<td>
                                    		{{ date('Y-m-d h:i:s A',strtotime($record->created_at)) }}
                                    	</td>
                                    	<td>

                                    		<a href="{{URL::to('admin/reports/view/'.$record->id)}}" title="{{ trans('View') }}" class="btn btn-info">
                                    			<i class="fa fa-eye"></i>
                                    		</a>

                                    		<a title="{{ trans('Delete') }}" href="{{ URL::to('admin/reports/delete/'.$record->id) }}"  class="delete_any_item btn btn-danger">
                                    			<i class="fa fa-trash-o"></i>
                                    		</a>

						</td>
					</tr>
					@endforeach
					@else
					<tr>
						<td colspan="5" class="text-center"><strong>{{ "No record found!" }}</strong></td>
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
