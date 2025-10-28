@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Complaints </li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form','route' => 'admin.ReportManagerlist','class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}

                    <div class="form-group">
                        {{ Form::text('user_name',((isset($searchVariable['user_name'])) ? $searchVariable['user_name'] : ''), ['id' => 'user_name', 'class' => 'form-control','placeholder'=>'Search by Name']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::select('status',['1' => 'Active', '0' => 'Inactive'],((isset($searchVariable['status'])) ? $searchVariable['status'] : ''), ['id' => 'status', 'class' => 'form-control form-control-dropdown','placeholder'=>'Status']) }}
                    </div>

                    <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                    <a href="{{Route('admin.ReportManagerlist')}}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>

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
					Complaints List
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
                                        		"admin.ReportManagerlist",
                                        		trans("User Name"),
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
                                        Number of Report
                                    </th>
                                    <th>
                                        Ban Status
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
                                        {{ isset($record->reported_user->full_name) ? ($record->reported_user->full_name) : '' }}
                                    </td>
                                    <td>
                                        {{ isset($record->count) ? $record->count : '' }}
                                    </td>
                                    <td>
                                        @can('REPORT_MANAGEMENT_CHANGE_STATUS')
                                        @if($record->reported_user != null && $record->reported_user->status == 1)
                                        <a title="Click To Deactive Status" href="{{URL::to('admin/report-manager-list/status/'.$record->to_id.'/0')}}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
                                        @endif
                                        @if($record->reported_user != null && $record->reported_user->status == 0)
                                        <a title="Click To Active Status" href="{{URL::to('admin/report-manager-list/status/'.$record->to_id.'/1')}}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
                                        @endif
                                        @endcan

                                    </td>
                                    <td>
                                        @can('REPORT_MANAGEMENT_VIEW')
                                        <a title="{{ trans('View') }}" href="{{URL::to('admin/report-manager-view/'.$record->to_id)}}" class="btn btn-warning">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        @endcan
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
