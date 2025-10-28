@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">
        <!-- <small>Welcome John Doe</small> -->
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
        <li><a href="{{route('admin.Countrylist')}}">Country List</a></li>
        <li class="active">{{ trans("Edit") }}</li>
    </ol>


</div>
<div id="page-inner">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Edit Country</div>
                    </div>
                </div>
                <div class="panel-body">
                    {{ Form::model($data,['role' =>'form','url'=>'admin/country-list/update/'.$data->id,'enctype' => 'multipart/form-data','id'=> 'upload-form']) }}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group clearValidation">
                                <label for="country_code">Country Code <span class="red_lab"> *</span></label>
                                {{ Form::number('country_code',$data->country_code,['class' => 'form-control ', 'placeholder' => "Country Code","required"=>"required"]) }}
                                @if ($errors->has('country_code'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('country_code') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group clearValidation">
                                <label for="name">Name <span class="red_lab"> *</span></label>
                                {{ Form::text('name',$data->name,['class' => 'form-control ', 'placeholder' => "Name","required"=>"required"]) }}
                                @if ($errors->has('name'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('name') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="row">
						 <div class="form-group">
							<div class="col-sm-4 upload_img">
                                <label for="exampleInputEmail1">Flag Image</label>
                                <input data-preview="#preview" name="flag" type="file" id="imageInput" accept="image/*">
                                <span id="file-size-error" class="text-danger"></span>
                                @if ($errors->has('flag'))
                                <span class="invalid-feedback error" role="alert">
                                    <strong>{{ $errors->first('flag') }}</strong>
                                </span>
                                @endif
                                <span class="red_lab" style="display: block">Note :- Best flag size 100x60</span>
                                <!-- @if(!empty($data->flag))
                                <div class="old_img">
                                    <img src="{{ url('public/uploads/flag/'.$data->flag) }}" width="100">
                                </div>
                                @endif -->
                                @if (File::exists(public_path() . "/uploads/flag/thumb-" . $data->flag))
                                <label for="exampleInputEmail1" class="exist_image">Existing Image</label>
                                <div class="old_img">
                                    <img src="{{ url('public/uploads/flag/thumb-'.$data->flag) }}" width="100">
                                </div>
                                @else
                                <div class="old_img">
                                    <img src="{{ url("public/images/no-image.png") }}" width="100">
                                </div>
                                @endif
								<br/>
                            </div>
							<div class="col-sm-2">
								<label class='image-preview'>Image preview</label>
								<img id="image-preview" class="image-preview" alt="Image Preview" class="img-fluid rounded-circle" width="150px">
							</div>
						</div>	
					</div>
					<div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary" id="submit-button">Submit</button>
                            <a href="{{ route('admin.Countrylist')}}" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>
                        </div>
                    </div>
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
			window.formReference = $("#upload-form").validate({			
			rules:{
				country_code:{
					required: true,
					minlength:1,
					maxlength:4,
					onlyInteger:true
					
				},
				name:{
					required: true,
					minlength:2,
					maxlength:30,
					notNumber:true
				},
				'flag':{
						 extension: "jpeg|png|jpg|gif|JPEG|PNG|JPG|GIF",	
						 filesize: 1,
				},
			},
			messages: {
				country_code: {minlength:"Please enter country code (minimum 1 digits and maximum 4 digits).",maxlength:"Please enter country code (minimum 1 digits and maximum 4 digits)."},
				name: {minlength:"Please enter country name (minimum 2 characters and maximum 30 characters).",maxlength:"Please enter country name (minimum 2 characters and maximum 30 characters)."}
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
		checkImage(false,'#upload-form');
	});
	
	
 	$("#imageInput").change(function(e) {		
		checkImage(true,'#upload-form');
	});
	
</script>
@stop
