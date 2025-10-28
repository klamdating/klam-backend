@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Notification List</li>
    </ol>
</div>
@php
$arrayNotificationType= Config::get('constants.arrayNotificationType');
@endphp
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form', 'route' => 'admin.ListNotification', 'class' => 'form-inline', 'method' => 'get','onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
					<div class="form_row">
					<div class="form_fields ">
                    <div class="form-group">
                        {{ Form::text('title', isset($searchVariable['title']) ? $searchVariable['title'] : '', ['id' => 'title', 'class' => 'form-control', 'placeholder' => 'Notification Title']) }}
                    </div>
					<!--
                    <div class="form-group">
                        {{ Form::text('username', isset($searchVariable['username']) ? $searchVariable['username'] : '', ['id' => 'username', 'class' => 'form-control', 'placeholder' => 'Search By User Name']) }}
                    </div>
					-->
                    <div class="form-group">
                        {{ Form::text('from', isset($searchVariable['from']) ? $searchVariable['from'] : '', ['id' => 'from', 'class' => 'form-control datepicker', 'placeholder' => 'From Date', 'autocomplete' => 'off']) }}
                    </div>
                    <div class="form-group">
                        {{ Form::text('to', isset($searchVariable['to']) ? $searchVariable['to'] : '', ['id' => 'to', 'class' => 'form-control datepicker', 'placeholder' => 'To Date', 'autocomplete' => 'off']) }}
                    </div>
					</div>
					<div class="form-action ">
                    <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                     
                    <a href="{{Route('admin.ListNotification')}}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans('Reset') }}</a>
                     <a href="{{ route('dropdown_exportExcel', ['name' => 'user_notifications']) }}" class="btn btn-success" style="margin-left:10px;">
                            <i class="fa fa-file-excel-o"></i> Export to Excel
                        </a>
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
                    Notification List
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                            {{ Form::open(['route' => 'admin.bulkDeleteNotification', 'method' => 'POST', 'id' => 'bulkDeleteForm']) }} 
                        <table class="table table-striped table-bordered table-hover">
                            <tbody>
                                <tr>
                                   <th><input type="checkbox" id="select_all"> All</th>
                                    <th>
                                        S.No
                                        <!-- {{ link_to_route(
                                                'admin.ListNotification',
                                                trans('Id'),
                                                [
                                                    'sortBy' => 'id',
                                                    'order' => $sortBy == 'id' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'id' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'id' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }} -->
                                    </th>
                                     
                                    <th>
                                        {{ link_to_route(
                                                'admin.ListNotification',
                                                trans('Title'),
                                                [
                                                    'sortBy' => 'Title',
                                                    'order' => $sortBy == 'Title' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'Title' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'Title' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                    </th>                                    
                                    <th>
                                        Description
                                    </th>

                                    <th>
                                        {{ link_to_route(
                                                'admin.ListNotification',
                                                trans('Received Date'),
                                                [
                                                    'sortBy' => 'created_at',
                                                    'order' => $sortBy == 'created_at' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'created_at' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'created_at' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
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
                                @if (!$result->isEmpty())
                                @foreach ($result as $key => $record)
                                <tr>
                                     <td><input type="checkbox" name="ids[]" value="{{ $record->id }}" class="row_checkbox"></td>
                                    <td>{{ $i }}
                                        
                                        @php
                                        $i++;
                                        @endphp
                                    </td>
                                   
                                    <td>
										<?php if($record->status == 0){
												echo  '<span style="color:#ee0c85;">'.$record->title.'</span>';									
										
											}else{ echo   $record->title;  } 
										?>
                                       
                                    </td>                                    
                                    <td>
                                        {{ $record->description }}
                                    </td>
                                    <td>
                                        {{ date('Y-m-d h:i:s A', strtotime($record->created_at)) }}
                                    </td>
                                    <td>
                                        @can('NOTIFICATION_DELETE')
                                        <a onclick="return confirm('Are you sure?')" title="{{ trans('Delete') }}" href="{{ URL::to('admin/list-notification/delete/'.$record->id) }}" class="delete_any_item btn btn-danger">
                                            <i class="fa fa-trash-o"></i>
                                        </a>
                                        @endcan
                                    </td>
                                </tr>
                                @endforeach
                                @else
                                <tr>
                                    <td colspan="7" class="text-center"><strong>{{ "No record found!" }}</strong></td>
                                </tr>
                                @endif



                            </tbody>
                        </table>
 <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete selected notifications?')">
                            <i class="fa fa-trash-o"></i> Delete Selected
                        </button>
                        {{ Form::close() }}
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
<script>
    document.getElementById('select_all').addEventListener('click', function () {
        document.querySelectorAll('.row_checkbox').forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });
</script>
@stop