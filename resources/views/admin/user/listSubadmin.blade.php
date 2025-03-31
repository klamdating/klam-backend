@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">
       
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Sub-Admin</li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form', 'route' => 'admin.listSubadmin', 'class' => 'form-inline', 'method' => 'get','onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
                    <div class="form_row">
                        <div class="form_fields ">
                            <div class="form-group">
                                {{ Form::text('full_name_mobile', isset($searchVariable['full_name_mobile']) ? $searchVariable['full_name_mobile'] : '', ['id' => 'full_name_mobile', 'class' => 'form-control','style'=>'width:300px;' ,'placeholder' => 'Search By Name, Phone Number, Email']) }}
                            </div>
                            <div class="form-group">
                                {{ Form::select('status', ['1' => 'Active', '0' => 'Inactive'], isset($searchVariable['status']) ? $searchVariable['status'] : '', ['id' => 'status', 'class' => 'form-control form-control-dropdown', 'placeholder' => 'Status']) }}
                            </div>
                            <div class="form-group">
                                {{ Form::text('from', isset($searchVariable['from']) ? $searchVariable['from'] : '', ['id' => 'from', 'class' => 'form-control datepicker', 'placeholder' => 'From Date', 'autocomplete' => 'off']) }}
                            </div>
                            <div class="form-group">
                                {{ Form::text('to', isset($searchVariable['to']) ? $searchVariable['to'] : '', ['id' => 'to', 'class' => 'form-control datepicker', 'placeholder' => 'To Date', 'autocomplete' => 'off']) }}
                            </div>
                            {{-- <div class="form-group">
                            {{ Form::text('phone_number', isset($searchVariable['phone_number']) ? $searchVariable['phone_number'] : '', ['id' => 'phone', 'class' => 'form-control', 'placeholder' => 'Phone Number']) }}
                        </div> --}}
                    </div>
                    <div class="form-action ">
                        <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                        <a href="{{ Route('admin.listSubadmin') }}" class="btn btn-primary" style="margin-right:5px;"><i class='fa fa-refresh '></i> {{ trans('Reset') }}</a>
                        <div class="form-action_status">
                            @can('SUB_ADMIN_ADD')
                            <a href="{{ Route('admin.Subadmin_add') }}" class="btn btn-success btn-small  pull-right" style="margin:0;">{{ trans('Add New Sub-Admin') }} </a>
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
                Sub-Admin List
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover">
                        <tbody>
                            <tr>
                                <th>
                                    S.No
                                </th>
                                <th>
                                    {{ link_to_route(
                                                'admin.listSubadmin',
                                                trans('Name'),
                                                [
                                                    'sortBy' => 'full_name',
                                                    'order' => $sortBy == 'full_name' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'full_name' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'full_name' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                </th>

                                <th>
                                   Email Id
                                </th>

                                <th>
                                   Phone No.
                                </th>
                                <th>
                                    Number of Assigned Permissions
                                </th>

                                <th>
                                    {{ link_to_route(
                                                'admin.listSubadmin',
                                                trans('Created On'),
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
                                    {{ link_to_route(
                                                'admin.listSubadmin',
                                                trans('Status'),
                                                [
                                                    'sortBy' => 'status',
                                                    'order' => $sortBy == 'status' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'status' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'status' && $order == 'asc'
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
                                <td>{{ $i }}
                                    @php
                                    $i++;
                                    @endphp
                                </td>
                                <td>
                                    {{ $record->full_name }}
                                </td>

                                <td>
                                    {{ $record->email }}
                                </td>

                                <td>
                                    +{{ !empty($record->phone_number) ? $record->phone_number : '-' }}
                                </td>
                                <td>
                                    {{ count($record->permissions) }}
                                </td>

                                <td>
                                    {{ date('Y-m-d h:i:s A', strtotime($record->created_at)) }}

                                </td>
                                <td>
                                    @if ($record->status == 1)
                                    <span class="label label-success">{{ trans('Activated') }}</span>
                                    @else
                                    <span class="label label-warning">{{ trans('Deactivated') }}</span>
                                    @endif

                                </td>
                                <td>
                                    @can('SUB_ADMIN_EDIT')
                                    <a title="{{ trans('Edit') }}" href="{{ URL::to('admin/sub-admin-list/edit/' . $record->id) }}" class="btn btn-primary">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    @endcan
                                    <!-- <a href="{{ URL::to('admin/users/view-user/' . $record->id) }}"
                                                        title="{{ trans('View') }}" class="btn btn-info">
                                                        <i class="fa fa-eye"></i>
                                                    </a> -->
                                    <!--
                                                        <a title="{{ trans('Delete') }}" href="{{ URL::to('admin/users/delete/' . $record->id) }}"  class="delete_any_item btn btn-danger">
                                                        <i class="fa fa-trash-o"></i>
                                                        </a>-->
                                    @can('SUB_ADMIN_CHANGE_STATUS')
                                    @if ($record->status == 1)
                                    <a title="Click To Deactive Status" href="{{ URL::to('admin/users/status/' . $record->id . '/0') }}" class=" btn btn-success btn-small status_any_item"><span class="fa fa-check"></span> </a>
                                    @else
                                    <a title="Click To Active Status" href="{{ URL::to('admin/users/status/' . $record->id . '/1') }}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
                                    @endif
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