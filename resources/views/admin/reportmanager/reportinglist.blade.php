@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>

    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}">Home</a></li>
        <li><a href="{{ Route('admin.ReportManagerlist') }}">Complaint</a></li>
        <li class="active">Who Complaint</li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    <a href="{{Route('admin.ReportManagerlist')}}" class="btn btn-primary" style="margin:0;"> {{ trans("Back") }}</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <!--   Kitchen Sink -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    Who Complaint List
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>
                                        S.No.
                                    </th>
                                    <th>
                                        Complainting Username
                                    </th>
                                    <th>
                                        Complaint Category
                                    </th>
                                    <th>
                                        Complaint Reason
                                    </th>
                                    <th>
                                        Complaint Date
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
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
                                        {{ isset($record->reporting_user->full_name) ? ($record->reporting_user->full_name) : '' }}
                                    </td>
                                    <td>
                                        {{ isset($record->category) ? $record->category : '' }}
                                    </td>
                                    <td>
                                        {{ isset($record->reason) ? $record->reason : '' }}
                                    </td>

                                    <td>
                                        {{ date('Y-m-d h:i:s A',strtotime($record->created_at)) }}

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
