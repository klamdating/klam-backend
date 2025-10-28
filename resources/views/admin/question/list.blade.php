@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">
       
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Question</li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form', 'route' => 'admin.listQuestion', 'class' => 'form-inline', 'method' => 'get','onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
                    <div class="form_row">
                        <div class="form_fields ">
                            <div class="form-group">
                                {{ Form::text('question_text', isset($searchVariable['question_text']) ? $searchVariable['question_text'] : '', ['id' => 'question_text', 'class' => 'form-control','style'=>'width:300px;' ,'placeholder' => 'Search By Question']) }}
                            </div>
                            
                            <div class="form-group">
                                {{ Form::text('from', isset($searchVariable['from']) ? $searchVariable['from'] : '', ['id' => 'from', 'class' => 'form-control datepicker', 'placeholder' => 'From Date', 'autocomplete' => 'off']) }}
                            </div>
                            <div class="form-group">
                                {{ Form::text('to', isset($searchVariable['to']) ? $searchVariable['to'] : '', ['id' => 'to', 'class' => 'form-control datepicker', 'placeholder' => 'To Date', 'autocomplete' => 'off']) }}
                            </div>
                           
                    </div>
                    <div class="form-action ">
                        <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                        <a href="{{ Route('admin.listQuestion') }}" class="btn btn-primary" style="margin-right:5px;"><i class='fa fa-refresh '></i> {{ trans('Reset') }}</a>
                        <div class="form-action_status">
                            @can('QUESTION_ADD')
                            <a href="{{ Route('admin.Question_add') }}" class="btn btn-success btn-small  pull-right" style="margin:0;">{{ trans('Add New Question') }} </a>
                            @endcan
                            <a href="{{ route('admin.nationality.exportExcel', request()->all()) }}" class="btn btn-success" style="margin-left:10px;">
						<i class="fa fa-file-excel-o"></i> Export to Excel
					</a>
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
               Question List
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
                                                'admin.listQuestion',
                                                trans('Question'),
                                                [
                                                    'sortBy' => 'question_text',
                                                    'order' => $sortBy == 'question_text' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'question_text' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'question_text' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                </th>

                              

                               
                                

                                <th>
                                    {{ link_to_route(
                                                'admin.listQuestion',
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
                                   {{ \Illuminate\Support\Str::limit($record->question_text, 100, '...') }}
                                </td>

                                
                               
                               
                                <td>
                                    {{ date('Y-m-d h:i:s A', strtotime($record->created_at)) }}

                                </td>
                                
                                <td>
                                    @can('QUESTION_EDIT')
                                    <a title="{{ trans('Edit') }}" href="{{ URL::to('admin/question-list/edit/' . $record->id) }}" class="btn btn-primary">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    @endcan
                                    @can('QUESTION_LIST')
                                    <a title="{{ trans('View') }}" href="{{ URL::to('admin/question-list/view/' . $record->id) }}" class="btn btn-primary">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    @endcan
                                   
                                   
                                </td>
                            </tr>
                            @endforeach
                            @else
                            <tr>
                                <td colspan="4" class="text-center"><strong>{{ "No record found!" }}</strong></td>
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