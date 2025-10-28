@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">
        <!-- <small>Welcome John Doe</small> -->
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
        <li><a href="{{route('admin.CoinManagerlist')}}">Coin Pack</a></li>
        <li class="active">{{ trans("Add") }}</li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Add Coin Pack</div>
                    </div>
                </div>
                <div class="panel-body">
                    {{ Form::open(['role' =>'form','route'=>'admin.CoinManager.save','enctype' => 'multipart/form-data','id'=>'coinForm']) }}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group clearValidation <?php echo ($errors->first('name')) ? 'has-error' : ''; ?>"">
                            <label for=" name">Coin Pack Name <span class="red_lab"> *</span></label>
                                {{ Form::text('name',old('name'),['class' => 'form-control ','maxlength'=>'150', 'placeholder' => "Name","required"=>"required"]) }}
                                @if ($errors->has('name'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('name') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group <?php echo ($errors->first('no_of_coin')) ? 'has-error' : ''; ?>"">
                            <label for=" no_of_coin">No.Of Coins <span class="red_lab"> *</span></label>
                                {{ Form::number('no_of_coin',null,['class' => 'form-control','maxlength'=>'150', 'placeholder' => "No. of Coins","required"=>"required"]) }}
                                @if ($errors->has('no_of_coin'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('no_of_coin') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
						</div>
						<div class="row">
                        <div class="col-md-6">
                            <div class="form-group <?php echo ($errors->first('total_price_in_coin')) ? 'has-error' : ''; ?>"">
                            <label for=" price">Price <span class="red_lab"> *</span></label>
                                {{ Form::number('price','',['class' => 'form-control','maxlength'=>'150', 'placeholder' => "Price","id"=>"price","required"=>"required"]) }}
                                @if ($errors->has('price'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('price') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group <?php echo ($errors->first('description')) ? 'has-error' : ''; ?>"">
                            <label for=" description">Description <span class="red_lab"> *</span></label>
                                {{ Form::text('description',old('description'),['class' => 'form-control','maxlength'=>'150', 'placeholder' => "Description","required"=>"required"]) }}
                                @if ($errors->has('description'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('description') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
						</div>

					<div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="price">In App Product Id <span class="red_lab"> *</span></label>
                                    {{ Form::text('product_id',old('product_id'),['class' => 'form-control', 'placeholder' => "In App Product Id"]) }}
                                    @if ($errors->has('product_id'))
                                        <span class="invalid-feedback" role="alert" >
                                            <strong>{{ $errors->first('product_id') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
							</div>
					<div class="row">
                        <div class="col-md-12">
                            <div class="form-group">

                                <button type="submit" class="btn btn-primary">Submit</button>
                                <a href="{{ route('admin.CoinManagerlist')}}" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>
                            </div>
                        </div>
                    </div>
                    </div>

                    
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
</div>

<script>  

	$(function() {	
		// Form Validation
		window.formReference = $("#coinForm").validate({			
			rules:{
				name:{
					required: true,
					minlength:2,
					maxlength:30,
					notNumber:true,
					
				},
				no_of_coin:{
					required: true,
					number:true,
					minlength:1,
					maxlength:8,
					min:1,
					onlyInteger:true
				},
				price:{
					required: true,
					number:true,					
					range: ['0.1', 100000]					
				},
				product_id:{
					required: true					
				},
				description:{
					required: true,
					minlength:2,
					maxlength:100,
				}
			},
			messages: {
				gift_name: "Please enter (minimum 2 characters and maximum 30 characters).",
				no_of_coin:{min:'Please enter a value greater than or equal to 1.',minlength:'Please enter (minimum 1 digit and maximum 3 digits).',maxlength:'Please enter (minimum 1 digit and maximum 3 digits).'},
				price:{min:'Please enter a value greater than or equal to 1.',minlength:'Please enter (minimum 1 digit and maximum 4 digits).',maxlength:'Please enter (minimum 1 digit and maximum 4 digits).'},
					description: {minlength:"Please enter (minimum 2 characters and maximum 100 characters).",maxlength:"Please enter (minimum 2 characters and maximum 100 characters)."},
				},
			errorClass: "help-inline",
			errorElement: "span",
			highlight:function(element, errorClass, validClass) {
				$(element).parents('.form-group').addClass('error');
				//$('.invalid-feedback').hide();
			},
			unhighlight: function(element, errorClass, validClass) {
				$(element).parents('.form-group').removeClass('error');
				$(element).parents('.form-group').addClass('success');
			},		
		});
	});


</script>


@stop

