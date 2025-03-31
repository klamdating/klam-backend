@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.CoinManagerlist') }}"><i class="fa fa-gift"></i> Coin Pack</a></li>
        <li class="active">Coin Pack Purchase </li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form','route' => 'admin.CoinManager.purchaselist','class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
					<div class="form_row">
					<div class="form_fields ">
                    <div class="form-group">
                        {{ Form::text('coin_name',((isset($searchVariable['coin_name'])) ? $searchVariable['coin_name'] : ''), ['id' => 'coin_name', 'class' => 'form-control','placeholder'=>'Coin Pack Name ']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::text('user_name',((isset($searchVariable['user_name'])) ? $searchVariable['user_name'] : ''), ['id' => 'user_name', 'class' => 'form-control','placeholder'=>'User Name ']) }}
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
                    <a href="{{Route('admin.CoinManager.purchaselist')}}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>
					</div></div>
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
                    Coin Pack Purchase List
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
                                        		"admin.CoinManager.purchaselist",
                                        		trans("User Name"),
                                        		array(
                                        		'sortBy' => 'full_name',
                                        		'order' => ($sortBy == 'full_name' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'full_name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'full_name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>
                                    <th>
                                        {{
                                        		link_to_route(
                                        		"admin.CoinManager.purchaselist",
                                        		trans("Coin Pack Name"),
                                        		array(
                                        		'sortBy' => 'coin_name',
                                        		'order' => ($sortBy == 'coin_name' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'coin_name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'coin_name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>




                                    <th>
                                        {{
                                        		link_to_route(
                                        		"admin.CoinManager.purchaselist",
                                        		trans("Purchased date"),
                                        		array(

                                        		'sortBy' => 'points.created_at',
                                        		'order' => ($sortBy == 'points.created_at' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'points.created_at' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'points.created_at' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>
                                    <th>
                                        {{
                                        		link_to_route(
                                        		"admin.CoinManager.purchaselist",
                                        		trans("Number Of Coins"),
                                        		array(
                                        		'sortBy' => 'points.points',
                                        		'order' => ($sortBy == 'points.points' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'points.points' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'points.points' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>
                                    <th>
                                        {{
                                        		link_to_route(
                                        		"admin.CoinManager.purchaselist",
                                        		trans("Price"),
                                        		array(
                                        		'sortBy' => 'price',
                                        		'order' => ($sortBy == 'price' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'price' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'price' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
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
                                        {{ $record->full_name }}
                                    </td>
                                    <td>
                                        {{ $record->coin_name }}
                                    </td>


                                    <td>
                                        {{ date('Y-m-d h:i:s A',strtotime($record->created_at)) }}

                                    </td>
                                    <td>
                                        {{ $record->points }}

                                    </td>
                                    <td>
                                       ${{ $record->price }}

                                    </td>

                                </tr>
                                @endforeach
                                @else
                                <tr>
                                   <td colspan="6" class="text-center"><strong>{{ "No record found!" }}</strong></td>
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
