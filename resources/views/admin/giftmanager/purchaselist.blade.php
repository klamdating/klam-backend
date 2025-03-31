@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.GiftManagerlist') }}"><i class="fa fa-gift"></i> Gift Management</a></li>
        <li class="active">Gift Purchase List </li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form','route' => 'admin.GiftManager.purchaselist','class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}

                    <div class="form-group">
                        {{ Form::text('name_price',((isset($searchVariable['name_price'])) ? $searchVariable['name_price'] : ''), ['id' => 'name_price', 'class' => 'form-control','placeholder'=>'Gift Name or Price']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::text('from',((isset($searchVariable['from'])) ? $searchVariable['from'] : ''), ['id' => 'from', 'class' => 'form-control datepicker','placeholder'=>'From Date']) }}
                    </div>

                    <div class="form-group">
                        {{ Form::text('to',((isset($searchVariable['to'])) ? $searchVariable['to'] : ''), ['id' => 'to', 'class' => 'form-control datepicker','placeholder'=>'To Date']) }}
                    </div>

                    <button type="submit" class="btn btn-primary">{{ trans('Search') }}</button>
                    <a href="{{Route('admin.GiftManager.purchaselist')}}" class="btn btn-primary" style="margin:0;"><i class='fa fa-refresh '></i> {{ trans("Reset") }}</a>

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
                    Gift Purchase List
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
                                        <!-- User Name
                                        full_name -->
                                        {{
                                        		link_to_route(
                                        		"admin.GiftManager.purchaselist",
                                        		trans("User Name"),
                                        		array(
                                        		'sortBy' => 'users.full_name',
                                        		'order' => ($sortBy == 'users.full_name' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'users.full_name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'users.full_name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>
                                    <th>
                                        {{
                                        		link_to_route(
                                        		"admin.GiftManager.purchaselist",
                                        		trans("Gift Name"),
                                        		array(
                                        		'sortBy' => 'name',
                                        		'order' => ($sortBy == 'name' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'name' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'name' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>


                                    <th>Image</th>

                                    <th>
                                        {{
                                        		link_to_route(
                                        		"admin.GiftManager.purchaselist",
                                        		trans("Purchased date"),
                                        		array(

                                        		'sortBy' => 'user_gifts.created_at',
                                        		'order' => ($sortBy == 'user_gifts.created_at' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'user_gifts.created_at' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'user_gifts.created_at' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>
                                    <th>
                                        {{
                                        		link_to_route(
                                        		"admin.GiftManager.purchaselist",
                                        		trans("Price In Coin"),
                                        		array(
                                        		'sortBy' => 'price_coin',
                                        		'order' => ($sortBy == 'price_coin' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'price_coin' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'price_coin' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>
                                    <th>
                                        {{
                                        		link_to_route(
                                        		"admin.GiftManager.purchaselist",
                                        		trans("Description"),
                                        		array(
                                        		'sortBy' => 'description',
                                        		'order' => ($sortBy == 'description' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'description' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'description' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
                                        		)
                                        	}}
                                    </th>

                                    <th>
									{{
                                        		link_to_route(
                                        		"admin.GiftManager.purchaselist",
                                        		trans("Receiver Name"),
                                        		array(
                                        		'sortBy' => 'receiverFullName',
                                        		'order' => ($sortBy == 'receiverFullName' && $order == 'desc') ? 'asc' : 'desc',
                                        		$query_string
                                        		),
                                        		array('class' => (($sortBy == 'receiverFullName' && $order == 'desc') ? 'sorting desc' : (($sortBy == 'receiverFullName' && $order == 'asc') ? 'sorting asc' : 'sorting')) )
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
                                        <?php if(isset($record->user->full_name)){
											echo $record->user->full_name;
										}else{
											echo 'N/A';
										} ?>
                                    </td>
                                    <td>
                                        {{ $record->name }}
                                    </td>
                                    <td>
                                        @if (File::exists(public_path() . "/uploads/giftmanager/thumb-" . $record->gift_image))
                                        <img src="{{ url("public/uploads/giftmanager/thumb-".$record->gift_image) }}" width="50">
                                        @else
                                        <img src="{{ url("public/images/no-image.png") }}" width="50">
                                        @endif
                                    </td>

                                    <td>
                                        {{ date('Y-m-d h:i:s A',strtotime($record->userGiftCreated)) }}

                                    </td>
                                    <td>
                                        {{ $record->price_coin }}

                                    </td>
                                    <td>
                                        {{ $record->description }}

                                    </td>
                                    <td>
                                        {{ $record->receiverFullName }}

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




@stop