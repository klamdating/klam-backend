@extends('admin.layouts.default_layout')


@section('content')
<div class="header">
    <h1 class="page-header">
        <!-- User -->
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Dating Coach</li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form', 'route' => 'admin.listcoaches', 'class' => 'form-inline', 'method' => 'get','onSubmit'=>'return checkDate();']) }}
                    @csrf
                    {{ Form::hidden('display') }}

                    <div class="form_row">
                        <div class="form_fields ">
                            <div class="form-group">
                                {{ Form::text('full_name_mobile', isset($searchVariable['full_name_mobile']) ? $searchVariable['full_name_mobile'] : '', ['id' => 'full_name_mobile', 'class' => 'form-control','style'=>'width:250px', 'placeholder' => 'Search By Name, Phone Number','autocomplete' => 'off']) }}
                            </div>


                            <div class="form-group">
                                {{ Form::select('status', ['1' => 'Pending', '2' => 'Approved','3' => 'Rejected'], isset($searchVariable['status']) ? $searchVariable['status'] : '', ['id' => 'status', 'class' => 'form-control form-control-dropdown', 'placeholder' => 'Status']) }}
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
                        <a href="{{ Route('admin.listcoaches') }}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans('Reset') }}</a>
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
               Dating Coach List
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
                                                'admin.listcoaches',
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
                                   Phone Number
                                </th>

                                 <th>
                                   Specialization
                                </th>
                                  <th>
                                   Bio
                                </th>
                                 <th>
                                  Plan Cost
                                </th>

                                <th>
                                    {{ link_to_route(
                                                'admin.listcoaches',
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
                                 Total Subscribers
                                </th>

                                <th>
                                    {{ link_to_route(
                                                'admin.listcoaches',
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
                                    +{{ !empty($record->phone_number) ? $record->phone_number : '-' }}
                                </td>
                                <td>
                                    {{ $record->specialization_names ?? '-' }}
                                </td>
                                <td>
                                    @if (!empty($record->bio) && strlen($record->bio) > 20)
    <div style="display:flex; align-items:center; justify-content:space-between;">
        <span id="bio-short-{{ $record->id }}">{{ Str::limit($record->bio, 20) }}</span>
        <a href="#" data-toggle="modal" data-target="#bioModal-{{ $record->id }}" class="btn btn-outline-primary btn-xs" style="margin-left:12px; border-radius:16px; font-weight:600; padding:2px 14px; background:#3E3E3E; color:#fff; border:none; box-shadow:0 2px 8px rgba(62,62,62,0.08); transition:background 0.2s; float:right;">View</a>
    </div>
    <!-- Modal -->
    <div class="modal fade" id="bioModal-{{ $record->id }}" tabindex="-1" aria-labelledby="bioModalLabel-{{ $record->id }}" aria-hidden="true">
      <div class="modal-dialog" style="max-width:520px; display:flex; align-items:center; min-height:100vh;">
        <div class="modal-content" style="border-radius:18px; box-shadow:0 8px 32px 0 rgba(62,62,62,0.37); border:0; margin:auto;">
          <div class="modal-header" style="background:#3E3E3E; border-bottom:0; border-radius:18px 18px 0 0; display:flex; align-items:center; justify-content:space-between;">
            <h4 class="modal-title" id="bioModalLabel-{{ $record->id }}" style="font-weight:bold; color:#fff; letter-spacing:1px;">Coach Bio</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size:28px; color:#fff; opacity:1; background:none; border:none; outline:none;">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body" style="font-size:17px; color:#222; background:#f8faff; padding:36px 28px; text-align:center;">
            <i class="fa fa-user-circle-o" style="font-size:44px; color:#3E3E3E; margin-bottom:12px;"></i>
            <div style="margin-top:18px; white-space:pre-line; line-height:1.7; color:#636e72; font-size:16px;">{{ $record->bio }}</div>
          </div>
          <div class="modal-footer" style="background:#f5f6fa; border-top:0; border-radius:0 0 18px 18px; display:flex; justify-content:center;">
            <button type="button" class="btn btn-gradient-primary" data-dismiss="modal" style="border-radius:8px; background:#3E3E3E; color:#fff; font-weight:600; padding:6px 24px; border:none;">Close</button>
          </div>
        </div>
      </div>
    </div>
@else
    {{ $record->bio ?? '-' }}
@endif
                                </td>
                                 <td>
                                     {{ isset($record->amount) && $record->amount !== '' ? '$' . $record->amount : '-' }}
                                </td>
                                <td>
                                    {{ date('Y-m-d h:i:s A', strtotime($record->created_at)) }}

                                </td>
                                <td>
                                    {{ $record->subscribersByCoach}}
                                </td>
                                <td>
                                    @if ($record->coach_status == 1)
                                    <span class="label label-warning">{{ trans('Pending') }}</span>
                                    @elseif ($record->coach_status == 3)
                                    <span class="label label-danger">{{ trans('Rejected') }}</span>
                                     @elseif ($record->coach_status == 2)
                                    <span class="label label-success">{{ trans('Approved') }}</span>
                                    @else
                                    <span class="label label-default">{{ trans('Deactivated') }}</span>
                                    @endif

                                </td>
                          
                                
                                <td>
                                    <a href="{{ URL::to('admin/coaches/view-coach/' . $record->id) }}" title="{{ trans('View') }}" class="btn btn-info">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    @can('USER_CHANGE_STATUS')
                                    @if ($record->coach_status == 2)
    <button type="button"
        class="btn btn-success btn-small status_any_item"
        data-toggle="modal"
        data-target="#rejectCoachModal"
        data-coach-id="{{ $record->id }}">
        <span class="fa fa-check"></span>
    </button>
@else
    <a title="Click To Approve the Coach" href="{{ URL::to('admin/coaches/status/' . $record->id . '/2') }}" class=" btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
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

<!-- Reject Coach Modal -->
<div class="modal fade" id="rejectCoachModal" tabindex="-1" role="dialog" aria-labelledby="rejectCoachModalLabel">
  <div class="modal-dialog" role="document">
    <form id="rejectCoachForm" method="GET">
      <div class="modal-content">
        <div class="modal-header">
          <h4 class="modal-title" id="rejectCoachModalLabel">Reject Coach</h4>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label for="rejection_reason">Reason for rejection:</label>
            <textarea class="form-control" id="rejection_reason" name="reason" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Reject</button>
        </div>
      </div>
    </form>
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

    $('#rejectCoachModal').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    var coachId = button.data('coach-id');
    var actionUrl = "{{ url('admin/coaches/status') }}/" + coachId + "/3";
    $('#rejectCoachForm').attr('action', actionUrl);
    $('#rejection_reason').val('');
});
$('#rejectCoachForm').on('submit', function() {
    if ($('#rejection_reason').val().trim() === '') {
        alert('Please provide a reason for rejection.');
        return false;
    }
    return true;
});
</script>

@stop
