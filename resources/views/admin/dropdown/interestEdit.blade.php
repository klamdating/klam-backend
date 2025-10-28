@extends('admin.layouts.default_layout')
@section('content')
<script type="text/javascript" src="https://cdn.ckeditor.com/4.4.7/full/ckeditor.js"></script>
<div class="header">
	<h1 class="page-header">

	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active">Interest</li>
	</ol>
</div>
<section id="page-inner">
	<div class="row">
		<div class="col-md-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<div class="card-title">
						<div class="title">Edit Interest</div>
					</div>
				</div>
				{!!  Form::model($data,['role' => 'form','class' => 'form-horizontal','enctype' => 'multipart/form-data','id'=>'interestForm']) !!}
				<div class="panel-body">
					<div class="form-group">
						<div class="col-sm-6 offset-sm-6 clearValidation">
							<label for="exampleInputEmail1">Name<span class="red_lab"> *</span></label>
							{{ Form::text('name',null , array('class' => 'form-control ','placeholder'=>'Name')) }}
							@if ($errors->has('name'))
							<span class="invalid-feedback" role="alert">
								<strong>{{ $errors->first('name') }}</strong>
							</span>
							@endif
						</div>
					</div>

					<div class="form-group">
						<div class="col-sm-4 upload_img">
							<label for="exampleInputEmail1">Image</label>
							<input data-preview="#preview" name="image" type="file" id="imageInput" accept="image/*">
							<span id="file-size-error" class="text-danger"></span>
							@if ($errors->has('image'))
							<span class="invalid-feedback error" role="alert">
								<strong>{{ $errors->first('image') }}</strong>
							</span>
							@endif

							@if (File::exists(public_path() . "/uploads/interests/thumb-" . $data->image))
							<label for="exampleInputEmail1" class="exist_image">Existing Image</label>
							<div class="old_img">
								<img src="{{ url('public/uploads/interests/thumb-'.$data->image) }}" width="100">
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

					<div class="box-footer">
						<button type="submit" class="btn btn-primary">Submit</button>
						<a href="{{ url('/admin/dropdown/interestList') }}" class="btn btn-default">{{ trans("Cancel") }}</a>
					</div>
				</div>
				{!! Form::close() !!}
			</div>
		</div>
	</div>
</section>
<?php $constant = ''; ?>

<script>		
	$(function() {	
		// Form Validation
		window.formReference = $("#interestForm").validate({			
			rules:{
				name:{
					required: true,
					minlength:2,
					maxlength:30,
					notNumber:true
				},
				'image':{
						 extension: "jpeg|png|jpg|gif|JPEG|PNG|JPG|GIF",	
						 filesize: 1,
				},
			},
			messages: {
				name: {minlength:"Please enter name (minimum 2 characters and maximum 30 characters).",maxlength:"Please enter name (minimum 2 characters and maximum 30 characters)."},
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
		checkImage(false,'#interestForm');
	});

	$("#imageInput").change(function(e) {		
		checkImage(true,'#interestForm');
	});
</script>
@endsection
