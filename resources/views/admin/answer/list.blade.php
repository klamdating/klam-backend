@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Answer</li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form', 'route' => 'admin.listAnswer', 'class' => 'form-inline', 'method' => 'get','onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
                    <div class="form_row">
                        <div class="form_fields ">
                            <div class="form-group">
                                {{ Form::text('answer_text', isset($searchVariable['answer_text']) ? $searchVariable['answer_text'] : '', ['id' => 'answer_text', 'class' => 'form-control','style'=>'width:300px;' ,'placeholder' => 'Search By Question,Answer']) }}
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
                            <a href="{{ Route('admin.listAnswer') }}" class="btn btn-primary" style="margin-right:5px;"><i class='fa fa-refresh '></i> {{ trans('Reset') }}</a>
                            <div class="form-action_status">
                                @can('ANSWER_ADD')
                                <a href="{{ Route('admin.Answer_add') }}" class="btn btn-success btn-small  pull-right" style="margin:0;">{{ trans('Add New Answer') }} </a>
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
                    Answer List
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
                                                'admin.listAnswer',
                                                trans('Question'),
                                                [
                                                    'sortBy' => 'question.question_text',
                                                    'order' => $sortBy == 'question.question_text' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'question.question_text' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'question.question_text' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                    </th>
                                    <th>
                                        {{ link_to_route(
                                                'admin.listAnswer',
                                                trans('Answer'),
                                                [
                                                    'sortBy' => 'answer_text',
                                                    'order' => $sortBy == 'answer_text' && $order == 'desc' ? 'asc' : 'desc',
                                                    $query_string,
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'answer_text' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'answer_text' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                    </th>

                                    <th>
                                        {{ link_to_route(
                                                'admin.listAnswer',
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
                                        {{ \Illuminate\Support\Str::limit($record->question->question_text ??'', 50, '...') }}
                                    </td>
                                    <td>
                                        {{ \Illuminate\Support\Str::limit($record->answer_text, 50, '...') }}
                                    </td>

                                    <td>
                                        {{ date('Y-m-d h:i:s A', strtotime($record->created_at)) }}

                                    </td>

                                    <td>
                                        @can('ANSWER_EDIT')
                                        <a title="{{ trans('Edit') }}" href="{{ URL::to('admin/answer-list/edit/' . $record->id) }}" class="btn btn-primary">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                        @endcan
                                        @can('ANSWER_LIST')
                                        <a title="{{ trans('View') }}" href="{{ URL::to('admin/answer-list/view/' . $record->id) }}" class="btn btn-primary">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        @endcan

                                        @can('ANSWER_DELETE')
                                        <a title="{{ trans('Delete') }}"
                                            href="{{ URL::to('admin/answer-list/delete/' . $record->id) }}"
                                            class="delete_any_item btn btn-danger">
                                            <i class="fa fa-trash-o"></i>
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
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function() {
        $('.delete_any_item').on('click', function(e) {
            e.preventDefault();

            const deleteUrl = $(this).attr('href');

            Swal.fire({
                title: "Are you sure you want to delete this?",
                text: "This action cannot be undone.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, delete it!"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = deleteUrl;
                }
            });
        });
    });
</script>


@stop