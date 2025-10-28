@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">CMS List</li>
    </ol>
</div>

<section id="page-inner">
    <!-- /.row -->
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
               
                <!-- <div class="panel-body">
                    {!! Form::open(['method' => 'get','role' => 'form','url' => 'admin/cms-manager','class' => 'mws-form']) !!}
                    {{ Form::hidden('display') }}
                    <div class="col-md-3 pl-0">
                        <div class="form-group">
                            {{ Form::text('name',((isset($searchVariable['name'])) ? $searchVariable['name'] : ''), ['class' => 'form-control' , 'placeholder' => 'Page Name']) }}
                        </div>
                        <div class="form-group">
                            {{ Form::text('from',((isset($searchVariable['from'])) ? $searchVariable['from'] : ''), ['id' => 'from', 'class' => 'form-control datepicker','placeholder'=>'From Date']) }}
                        </div>

                        <div class="form-group">
                            {{ Form::text('to',((isset($searchVariable['to'])) ? $searchVariable['to'] : ''), ['id' => 'to', 'class' => 'form-control datepicker','placeholder'=>'To Date']) }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-search"></i></button>
                            <a href="{{ URL::to('admin/cms-manager') }}" class="btn btn-primary"><i class="fa fa-refresh"></i></a>
                        </div>
                    </div>
                    {!! Form::close() !!}
                </div> -->
                <div class="panel-body">
                    {{ Form::open(['role' => 'form','url' => 'admin/cms-manager','class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
					<div class="form_row">
					<div class="form_fields ">
                    <div class="form-group">
                        {{ Form::text('name',((isset($searchVariable['name'])) ? $searchVariable['name'] : ''), ['class' => 'form-control' , 'placeholder' => 'Page Name']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::text('from',((isset($searchVariable['from'])) ? $searchVariable['from'] : ''), ['id' => 'from', 'class' => 'form-control datepicker','placeholder'=>'From Date']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::text('to',((isset($searchVariable['to'])) ? $searchVariable['to'] : ''), ['id' => 'to', 'class' => 'form-control datepicker','placeholder'=>'To Date']) }}
                    </div>
					</div>
					<div class="form-action ">
                    <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                    <a href="{{ URL::to('admin/cms-manager') }}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>
					</div></div>	
                    {{ Form::close() }}

                </div>
            </div>
        </div>
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">CMS List</div>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <tr>
                                <th>S.No.</th>
                                <th width="15%">
                                    {{
                                        link_to_route(
                                        "Cms.index",
                                        trans("Page Name"),
                                        array(
                                            'sortBy' => 'name',
                                            'order' => ($sortBy == 'name' && $order == 'desc') ? 'asc' : 'desc',
                                            $query_string
                                        ),
                                        array('class' => (($sortBy == 'name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                </th>
                                <th width="10%">
                                    {{
                                        link_to_route(
                                        "Cms.index",
                                         trans("Page Title"),
                                        array(
                                            'sortBy' => 'title',
                                            'order' => ($sortBy == 'title' && $order == 'desc') ? 'asc' : 'desc',
                                            $query_string
                                        ),
                                        array('class' => (($sortBy == 'title' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'title' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                </th>
                                <th>{{ trans("Page Description") }}</th>
                                <th width="12%">
                                    {{
                                        link_to_route(
                                        "Cms.index",
                                        trans("Updated On"),
                                        array(
                                            'sortBy' => 'name',
                                            'order' => ($sortBy == 'name' && $order == 'desc') ? 'asc' : 'desc',
                                            $query_string
                                        ),
                                        array('class' => (($sortBy == 'name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                </th>
                                <th width="8%">Action</th>
                            </tr>
                            @php
                            $i = 1;
                            if (isset($_REQUEST['page']) && !empty($_REQUEST['page'])) {
                            $page = $_REQUEST['page'];
                            $limit = Config::get('constants.ADMIN_PAGINATION_LIMIT');
                            $i = ($page - 1) * $limit + 1;
                            }
                            @endphp
                            @if(isset($result) && !$result->isEmpty())
                            <?php $count = 1; ?>
                            @foreach($result as $key=>$value)
                            <tr>
                                <td>{{ $i }}
                                    @php
                                    $i++;
                                    @endphp
                                </td>
                                <td>{{ isset($value->name) ? ($value->name) : ''}}</td>
                                <td>{{ isset($value->title) ? ($value->title) : ''}}</td>
                                <td>{{ strip_tags(Str::limit($value->body, 300)) }}</td>
                                <td>{{ isset($value->updated_at) ?  date('Y-m-d h:i:s A',strtotime($value->updated_at)) : ''}}</td>
                                <td>
                                    @can('CMS_MANGER_EDIT')
                                    <a href="{{ url('admin/cms-manager/edit-cms/'.$value->id)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
                                    @endcan

                                </td>
                            </tr>
                            <?php $count++;  ?>
                            @endforeach
                            @else
                            <tr>
                                <td colspan="6" class="text-center"><strong>{{ "No record found!" }}</strong></td>
                            </tr>
                            @endif
                        </table>
                        <div class="box-footer clearfix">
                                    @include('pagination.default', ['paginator' => $result])
                        </div>        
                    </div>
                </div><!-- /.panel-body -->
            </div><!-- /.panel panel-default -->

        </div>

    </div>
</section>



@stop