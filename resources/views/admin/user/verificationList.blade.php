    @extends('admin.layouts.default_layout')
    @section('content')
    <div class="header"> 
    	<h1 class="page-header">
    		User Verification list 
    	</h1>
    	<ol class="breadcrumb">
    		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
    		<li class="active">User Verification list</li>
    	</ol>         
    </div>
    <div id="page-inner">
                        <div class="row">
                        	<div class="col-md-12">
                        		<!--   Kitchen Sink -->
                        		<div class="panel panel-default">
                        			<div class="panel-heading">
                        				User Verification list
                        			</div>
                        			<div class="panel-body">
                        				<div class="table-responsive">
                        					<table class="table table-striped table-bordered table-hover">
                        						<thead>
                                            <tr>
                                            <th>
                                                {{
                                                    link_to_route(
                                                    "admin.userVerificationList",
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
                                            <th>User Profile Name</th>
                                            <th>Photo</th>
                                            <th>ID Proof</th>
                                            <th>
                                            	{{
                                            		link_to_route(
                                            		"admin.userVerificationList",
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
                                        
                                    @if(!$result->isEmpty())
                                        @foreach($result as $key => $record)  
                                        <tr>
                                            <td>{{ $record->id }}</td>
                                        	<td>{{ $record->name }}</td>
                                            <td><img src="{{ asset('public/uploads/verification/'.$record->user_id.'/'.$record->photo) }}" width="200px"></td>
                                            <td>
                                                @if($record->id_proof !== NULL && $record->id_proof != "")
                                                <img src="{{ asset('public/uploads/verification/'.$record->user_id.'/'.$record->id_proof) }}" width="200px">
                                                @endif 

                                            </td>
                                     
                                        	<td>{{ date('Y-m-d h:i:s A',strtotime($record->created_at)) }}</td>
                                        	<td>
                                             
                                             <a href="{{ route('admin.verificationStatus',[$record->user_id,1])}}" title="{{trans('Accept')}}" class="delete_any_item btn btn-success">Accept</a>

                                             <a href="{{ route('admin.verificationStatus',[$record->user_id,2])}}" title="{{trans('Reject ')}}" class="delete_any_item btn btn-danger">Reject</a>   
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