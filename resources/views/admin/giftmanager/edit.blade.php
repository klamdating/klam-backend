@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">
        <!-- <small>Welcome John Doe</small> -->
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
        <li><a href="{{route('admin.GiftManagerlist')}}">Gift </a></li>
        <li class="active">{{ trans("Edit") }}</li>
    </ol>


</div>
<div id="page-inner">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Edit Gift</div>
                    </div>
                </div>
                <div class="panel-body">
                    {{ Form::model($data,['role' =>'form','url'=>'admin/gift-manager-list/update/'.$data->id,'enctype' => 'multipart/form-data','id'=>'giftForm']) }}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group clearValidation">
                                <label for="gift_name">Gift Name <span class="red_lab"> *</span></label>
                                {{ Form::text('gift_name',null,['class' => 'form-control ', 'placeholder' => "Gift Name", 'required' => "required"]) }}
                                @if ($errors->has('gift_name'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('gift_name') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
						  <div class="col-md-6">
                            <div class="form-group">
                                <label for="total_price_in_coin">Number of coins <span class="red_lab"> *</span></label>
                                {{ Form::number('total_price_in_coin',null,['class' => 'form-control','id' => 'total_price_in_coin', 'placeholder' => "Number of coins", 'required' => "required"]) }}
                                @if ($errors->has('total_price_in_coin'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('total_price_in_coin') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
					</div>	                    	
                    <div class="row">    
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="description">Description <span class="red_lab"> *</span></label>
                                {{ Form::text('description',null,['class' => 'form-control', 'placeholder' => "Description", 'required' => "required"]) }}
                                @if ($errors->has('description'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('description') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>					  
                        <div class="col-md-6" >
							<label for="description">Gift Type <span class="red_lab"> *</span></label>
							<div >
                            {{ Form::radio('gift_type',0,['class' => 'form-control','placeholder' => "gift_type","id"=>"free"]) }}
							@if ($errors->has('gift_type'))
								<span class="invalid-feedback" role="alert" >
									<strong>{{ $errors->first('gift_type') }}</strong>
								</span>
							@endif
                            <label for="free">Free</label>

                            {{ Form::radio('gift_type',1,['class' => 'form-control', 'placeholder' => "gift_type","id"=>"paid"]) }}
							@if ($errors->has('gift_type'))
								<span class="invalid-feedback" role="alert" >
									<strong>{{ $errors->first('gift_type') }}</strong>
								</span>
							@endif
                            <label for="paid">Paid</label><br/><br/><br/>
							</div>
						</div>
                     </div>	
                    <div class="row">      
							<div class="form-group">
								<div class="col-md-4 upload_img">
									<label for="gift_image">Gift Image</label>
									<input data-preview="#preview" name="gift_image" type="file" id="imageInput" accept="gift_image/*">
									<span id="file-size-error" class="text-danger"></span>
									@if ($errors->has('gift_image'))
									<span class="invalid-feedback error" role="alert">
										<strong>{{ $errors->first('gift_image') }}</strong>
									</span>
									@endif
									<span class="red_lab" style="display: block">Note :- Best Image size 100x60</span>

									@if (File::exists(public_path() . "/uploads/giftmanager/thumb-" . $data->gift_image))
									<label for="exampleInputEmail1" class="exist_image">Existing Image</label>
									<div class="old_img">
										<img src="{{ url('public/uploads/giftmanager/thumb-'.$data->gift_image) }}" width="100">
									</div>
									@else
									<label for="exampleInputEmail1" class="exist_image">Existing Image</label>
									<div class="old_img">
										<img src="{{ url("public/images/no-image.png") }}" width="100">
									</div>
									@endif
								</div>
							<div class="col-sm-2">
								<label for="exampleInputEmail1" class='image-preview'>Image preview</label>
								<img id="image-preview" class="image-preview" alt="Image Preview" class="img-fluid rounded-circle" width="150px">
							</div>
						</div>
                    </div>
					<input type="hidden" id="gift_old_value"  value="{{ old('gift_type', $data->gift_type) }}">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group" style="margin:10px">
                                <button type="submit" class="btn btn-primary">Submit</button>
                                <a href="{{ route('admin.GiftManagerlist')}}" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>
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
		window.formReference = $("#giftForm").validate({			
			rules:{
				gift_name:{
					required: true,
					minlength:2,
					maxlength:30,
					notNumber:true
				},
				total_price_in_coin:{
					required: true,
					number:true,
					range: ['1', 100000],
					onlyInteger:true,
					min:1
				},
				description:{
					required: true,
					minlength:2,
					maxlength:100,
				},
				'gift_image':{
						 extension: "jpeg|png|jpg|gif|JPEG|PNG|JPG|GIF",	
						 filesize: 1,
				},
			},
			messages: {
				gift_name: {minlength:"Please enter (minimum 2 characters and maximum 30 characters).",maxlength:"Please enter (minimum 2 characters and maximum 30 characters)."},
				total_price_in_coin:{min:'Please enter a value greater than or equal to 1.',minlength:'Please enter number of coin (minimum 1 digit and maximum 3 digits).',maxlength:'Please enter number of coin (minimum 1 digit and maximum 3 digits).'},
				//total_price_in_coin: "Please enter number of coin (minimum 1 digit and maximum 3 digits).",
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
		checkImage(false,'#giftForm');
	});

	$("#imageInput").change(function(e) {		
		checkImage(true,'#giftForm');
	});

	$('#giftForm').submit(function (event) {
		var gift_type = $('input[name="gift_type"]:checked').val();
		
		if (this.value == 0) {
            $("#total_price_in_coin").attr('disabled', 'disabled');
        } else if (this.value == 1) {
            $("#total_price_in_coin").removeAttr('disabled');
        }

  });



	$(document).ready(function() {
		
	

		var old_gift_val=	$('#gift_old_value').val();
		if (old_gift_val == 0) {
            $("#total_price_in_coin").attr('disabled', 'disabled');
        } else if (old_gift_val == 1) {
            $("#total_price_in_coin").removeAttr('disabled');
        }


	
	});
    $('input[type=radio][name=gift_type]').change(function() {
        if (this.value == 0) {
            $("#total_price_in_coin").attr('disabled', 'disabled');
        } else if (this.value == 1) {
            $("#total_price_in_coin").removeAttr('disabled');
        }
    });
	
</script>

	<!-- <?php if(isset($data->gift_type) && $data->gift_type == 0) { ?>
		<script> $("#total_price_in_coin").attr('disabled', 'disabled');</script>
	<?php }else{ ?>
		 <script> $("#total_price_in_coin").removeAttr('disabled');</script>
	<?php } ?> -->
@stop
