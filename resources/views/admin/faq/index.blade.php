@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">FAQ/Privacy Policy List</li>
    </ol>
</div>

<section id="page-inner">
    <!-- /.row -->
    <div class="row">
        <?php
                                    function formatTitle($string) {
                                        // Check if the minus sign is present
                                        if (strpos($string, '-') !== false) {
                                            // Remove the minus sign and convert to title case
                                            $string = ucwords(str_replace('-', ' ', $string));
                                        } else {
                                            if($string=='faq'){
                                                $string = strtoupper($string);
                                            }else{
                                                $string = ucwords($string);
                                            }

                                        }
                                        return $string;
                                    }
                                ?>
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form','url' => 'admin/faq-list','class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
					<div class="form_row">
						<div class="form_fields ">
							<div class="form-group">
								{{ Form::text('question',((isset($searchVariable['question'])) ? $searchVariable['question'] : ''), ['class' => 'form-control' , 'placeholder' => 'Question']) }}
							</div>

							<div class="form-group">
                                {{ Form::select('category', ['' => 'Select Page'] + $faqCategories, request('category'), ['class' => 'form-control']) }}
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
                    		<a href="{{ URL::to('admin/faq-list') }}" class="btn btn-primary" style="margin:30;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>

							@can('FAQ_ADD')
								<a href="{{ Route('admin.faq.add') }}" class="btn btn-success btn-small  pull-right" style="margin:0;">{{ trans('Add New FAQ/Privacy Policy') }} </a>
								@endcan
						</div>
					</div>

                    {{ Form::close() }}

                </div>
            </div>
        </div>
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">FAQ/Privacy Policy List</div>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <tr>
                                <th>S.No.</th>
                                <th width="1%">
                                    {{
                                        link_to_route(
                                        "admin.faq.index",
                                        trans("Question"),
                                        array(
                                            'sortBy' => 'question',
                                            'category' =>isset($_REQUEST['category']) ? htmlspecialchars($_REQUEST['category']) : '',
                                            'order' => ($sortBy == 'question' && $order == 'desc') ? 'asc' : 'desc',

                                        ),
                                        array('class' => (($sortBy == 'question' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'question' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                </th>
                                <th width="30%">
                                    {{
                                        link_to_route(
                                        "admin.faq.index",
                                         trans("Answer"),
                                        array(
                                            'sortBy' => 'answer',
                                            'category' =>isset($_REQUEST['category']) ? htmlspecialchars($_REQUEST['category']) : '',
                                            'order' => ($sortBy == 'answer' && $order == 'desc') ? 'asc' : 'desc',

                                        ),
                                        array('class' => (($sortBy == 'answer' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'answer' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                </th>
                                <th>
                                    {{ link_to_route(
                                                'admin.faq.index',
                                                trans('Category'),
                                                [
                                                    'sortBy' => 'category',
                                                    'category' =>isset($_REQUEST['category']) ? htmlspecialchars($_REQUEST['category']) : '',
                                                    'order' => $sortBy == 'category' && $order == 'desc' ? 'asc' : 'desc',
                                                ],
                                                [
                                                    'class' =>
                                                        $sortBy == 'category' && $order == 'desc'
                                                            ? 'sorting desc'
                                                            : ($sortBy == 'category' && $order == 'asc'
                                                                ? 'sorting asc'
                                                                : 'sorting'),
                                                ],
                                            ) }}
                                </th>
                                <th width="40%">
                                    {{
                                        link_to_route(
                                        "admin.faq.index",
                                        trans("Updated On"),
                                        array(
                                            'sortBy' => 'question',
                                            'category' =>isset($_REQUEST['category']) ? htmlspecialchars($_REQUEST['category']) : '',
                                            'order' => ($sortBy == 'question' && $order == 'desc') ? 'asc' : 'desc',

                                        ),
                                        array('class' => (($sortBy == 'question' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'question' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        )
                                    }}
                                </th>
								<th>
                                    {{ link_to_route(
                                                'admin.faq.index',
                                                trans('Status'),
                                                [
                                                    'sortBy' => 'status',
                                                    'category' =>isset($_REQUEST['category']) ? htmlspecialchars($_REQUEST['category']) : '',
                                                    'order' => $sortBy == 'status' && $order == 'desc' ? 'asc' : 'desc',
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
                                <th width="15%">Action</th>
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
                                <td>{{ isset($value->question) ? (substr(strip_tags($value->question), 0, 20) . (strlen($value->question) > 20 ? '...' : '')) : '' }}</td>
                                <td>{!! isset($value->answer) ? (substr(strip_tags($value->answer), 0, 50) . (strlen($value->answer) > 50 ? '...' : '')) : '' !!}</td>
                                <td><?php echo  $formattedString = formatTitle($value->category); ?></td>

                                <td>{{ isset($value->updated_at) ?  date('Y-m-d h:i:s A',strtotime($value->updated_at)) : ''}}</td>
								<td>
                                    @if ($value->status == 1)
                                    <span class="label label-success">{{ trans('Activated') }}</span>
                                    @else
                                    <span class="label label-warning">{{ trans('Deactivated') }}</span>
                                    @endif

                                </td>

                                <td>
                                    @can('FAQ_EDIT')
                                    <a href="{{ url('admin/faq-list/edit/'.$value->id)}}" title="Edit" class="btn btn-primary"><i class="fa fa-edit "></i></a>
                                    @endcan

									@can('FAQ_CHANGE_STATUS')
										@if ($value->status == 1)
											<a title="Click To Deactivate Status" href="{{ URL::to('admin/faq-list/status/' . $value->id . '/0') }}" class="btn btn-success btn-small status_any_item"><span class="fa fa-check"></span></a>
										@else
											<a title="Click To Activate Status" href="{{ URL::to('admin/faq-list/status/' . $value->id . '/1') }}" class="btn btn-warning btn-small status_any_item"><span class="fa fa-ban"></span></a>
										@endif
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
