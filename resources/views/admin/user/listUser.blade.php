@extends('admin.layouts.default_layout')


@section('content')
<div class="header">
    <h1 class="page-header">
        <!-- User -->
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">User</li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form', 'route' => 'admin.listUsers', 'class' => 'form-inline', 'method' => 'get','onSubmit'=>'return checkDate();']) }}
                    @csrf
                    {{ Form::hidden('display') }}

                    <div class="form_row">
                        <div class="form_fields ">
                            <div class="form-group">
                                {{ Form::text('full_name_mobile', isset($searchVariable['full_name_mobile']) ? $searchVariable['full_name_mobile'] : '', ['id' => 'full_name_mobile', 'class' => 'form-control','style'=>'width:250px', 'placeholder' => 'Search By Name, Phone Number','autocomplete' => 'off']) }}
                            </div>


                            <div class="form-group">
                                {{ Form::select('status', ['1' => 'Active', '0' => 'Inactive'], isset($searchVariable['status']) ? $searchVariable['status'] : '', ['id' => 'status', 'class' => 'form-control form-control-dropdown', 'placeholder' => 'Status']) }}
                            </div>
                            <div class="form-group">
                                {{ Form::select('subscription_type', ['0' => 'Free', '1' => 'Paid'], isset($searchVariable['subscription_type']) ? $searchVariable['subscription_type'] : '', ['id' => 'subscription_type', 'class' => 'form-control form-control-dropdown', 'placeholder' => 'Subscription Type']) }}
                            </div>
                            <div class="form-group">
                                {{ Form::text('from', isset($searchVariable['from']) ? $searchVariable['from'] : '', ['id' => 'from', 'class' => 'form-control datepicker', 'placeholder' => 'From Date', 'autocomplete' => 'off']) }}
                            </div>
                            <div class="form-group">
                                {{ Form::text('to', isset($searchVariable['to']) ? $searchVariable['to'] : '', ['id' => 'to', 'class' => 'form-control datepicker', 'placeholder' => 'To Date', 'autocomplete' => 'off']) }}
                            </div>
                            <ul id="suggestions"></ul>
                            {{-- <div class="form-group">
                            {{ Form::text('phone_number', isset($searchVariable['phone_number']) ? $searchVariable['phone_number'] : '', ['id' => 'phone', 'class' => 'form-control', 'placeholder' => 'Phone Number']) }}
                        </div> --}}
                    </div>
                    <div class="form-action ">
                        <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                        <a href="{{ Route('admin.listUsers') }}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans('Reset') }}</a>
                        <a href="{{ route('admin.users.exportExcel', request()->all()) }}" class="btn btn-success" style="margin-left:10px;">
    <i class="fa fa-file-excel-o"></i> Export to Excel
</a>
                        <!-- <a href="{{ Route('admin.user_add') }}" class="btn btn-success btn-small  pull-right" style="margin:0;">{{ trans('Add New User') }} </a> -->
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
                User List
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
                                    {{ link_to_route(
                                                'admin.listUsers',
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
                                    {{ link_to_route(
                                                'admin.listUsers',
                                                trans('Phone Number'),
                                                [
                                                    'sortBy' => 'phone_number',
                                                    'order' => $sortBy == 'phone_number' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'phone_number' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'phone_number' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                </th>

                                <th>
                                    {{ link_to_route(
                                                'admin.listUsers',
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
                                    {{ link_to_route(
                                                'admin.listUsers',
                                                trans('Profile Complete'),
                                                [
                                                    'sortBy' => 'is_profile_completed',
                                                    'order' => $sortBy == 'is_profile_completed' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'is_profile_completed' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'is_profile_completed' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                </th>
                                <th>
                                    {{ link_to_route(
                                                'admin.listUsers',
                                                trans('User Verified'),
                                                [
                                                    'sortBy' => 'is_verified',
                                                    'order' => $sortBy == 'is_verified' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'is_verified' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'is_verified' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                </th>
                                <th>
                                    {{ link_to_route(
                                                'admin.listUsers',
                                                trans('Subscription Type'),
                                                [
                                                    'sortBy' => 'subscription_plan',
                                                    'order' => $sortBy == 'subscription_plan' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'subscription_plan' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'subscription_plan' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                </th>
                                <th>
                                    {{ link_to_route(
                                                'admin.listUsers',
                                                trans('Registered On'),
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
                                <td>{{ $i }}
                                    @php
                                    $i++;
                                    @endphp
                                </td>
                                <td>
                                    {{ $record->full_name }}
                                </td>

                                <td>
                                    +{{ !empty($record->phone_number) ? $record->phone_number : '-' }}
                                </td>

                                <td>
                                    @if ($record->status == 1)
                                    <span class="label label-success">{{ trans('Activated') }}</span>
                                    @elseif ($record->status == 3)
                                    <span class="label label-warning">{{ trans('Deactivated By User') }}</span>
                                    @else
                                    <span class="label label-warning">{{ trans('Deactivated') }}</span>
                                    @endif

                                </td>
                                <td>{!! $record->is_profile_completed == 6
                                    ? '<span class="label label-success">Yes</span>'
                                    : '<span class="label label-warning">No</span>' !!}</td>
                                <td>
								<?php
									if($record->is_verified){
										echo '<span class="label label-success">Yes</span>';
									}else{
										echo '<span class="label label-danger">No</span>';
									}
								?>

                                <td>
								<?php
									if($record->subscription_plan==1){
                                        echo '<span class="label label-danger">Free</span>';
										
									}else{
										echo '<span class="label label-success">Paid</span>';
									}
								?>
									</td>
                                <td>
                                    {{ date('Y-m-d h:i:s A', strtotime($record->created_at)) }}

                                </td>
                                <td>
                                    <!--<a title="{{ trans('Edit') }}" href="{{ URL::to('admin/users/edit/' . $record->id) }}" class="btn btn-primary">
                                                        <i class="fa fa-pencil"></i>
                                                        </a>-->
                                    <a href="{{ URL::to('admin/users/view-user/' . $record->id) }}" title="{{ trans('View') }}" class="btn btn-info">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <!--
                                                        <a title="{{ trans('Delete') }}" href="{{ URL::to('admin/users/delete/' . $record->id) }}"  class="delete_any_item btn btn-danger">
                                                        <i class="fa fa-trash-o"></i>
                                                        </a>
                    -->
                                    @can('USER_CHANGE_STATUS')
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

<script>
    $(document).ready(function() {
        $('#full_name_mobile').on('input', function() {
            var keyword = $(this).val();

            var routeUrl = "{{ route('admin.keyword_search') }}";

            // Perform an AJAX request to fetch suggestions
            $.ajax({
                url: routeUrl,
                method: 'POST',

                data: {
                    "keyword": keyword,
                    "_token": "{{ csrf_token() }}",
                },
                success: function(data) {

                    // Clear previous suggestions
                    $('#suggestions').show().empty();

                    // Check if data is an array
                    if (data.length > 0) {
                        // Iterate through the data and append each suggestion to the 'suggestions' element
                        data.forEach(function(suggestions) {
                            $('#suggestions').append('<li>' + suggestions + '</li>');
                        });
                    } else {
                        // Handle the case when data is not an array or is empty
                        $('#suggestions').append('<li>No suggestions found</li>');
                    }

                }
            });
        });
        // Add an event listener to the suggestions list to handle click events
        $('#suggestions').on('click', 'li', function() {
            // Get the clicked suggestion's text
            var suggestionText = $(this).text();
            if (suggestionText !== "No suggestions found") {

                // Populate the search input field with the clicked suggestion
                $('#full_name_mobile').val(suggestionText);
            }

            // Clear the suggestions list
            $('#suggestions').empty();
        });
    });
</script>

@stop
