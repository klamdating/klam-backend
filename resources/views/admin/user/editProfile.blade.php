@extends('admin.layouts.default_layout')
@section('content')

<div class="header">
	<h1 class="page-header">
	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active">User Profile</li>
	</ol>
</div>
<section id="page-inner">
	<div class="row">
		<div class="col-xs-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<div class="card-title">
						<div class="title">User Profile</div>
					</div>
				</div>
				{!! Form::open(array('route' => 'update-profile','method'=>'POST' ,'enctype' => 'multipart/form-data','class'=>'form-horizontal','id'=>'editProfileForm' )) !!}


				<div class="panel-body">
					{{--
							<div class="form-group">
								<div class="col-sm-8">
									<label for="exampleInputEmail1">Name<span class="red_lab"> *</span></label>
									{{ Form::text('full_name' , $authDetail->full_name , array('class' => 'form-control','placeholder'=>'Enter Name')) }}
					@if ($errors->has('full_name'))
					<span class="invalid-feedback" role="alert">
						<strong>{{ $errors->first('full_name') }}</strong>
					</span>
					@endif
				</div>
			</div>
			--}}
			<div class="form-group">
				<div class="col-sm-8">
					<label for="exampleInputEmail1">First Name<span class="red_lab"> *</span></label>
					{{ Form::text('first_name' , $authDetail->first_name , array('class' => 'form-control','placeholder'=>'Enter First Name')) }}
					@if ($errors->has('first_name'))
					<span class="invalid-feedback" role="alert">
						<strong>{{ $errors->first('first_name') }}</strong>
					</span>
					@endif
				</div>
			</div>
			<div class="form-group">
				<div class="col-sm-8">
					<label for="exampleInputEmail1">Last Name<span class="red_lab"> *</span></label>
					{{ Form::text('last_name' , $authDetail->last_name , array('class' => 'form-control','placeholder'=>'Enter Last Name')) }}
					@if ($errors->has('last_name'))
					<span class="invalid-feedback" role="alert">
						<strong>{{ $errors->first('last_name') }}</strong>
					</span>
					@endif
				</div>
			</div>
			<div class="form-group">
				<div class="col-sm-8 clearValidation">
					<label for="exampleInputEmail1">Email<span class="red_lab"> *</span></label>
					{{ Form::text('email' ,$authDetail->email , array('class' => 'form-control','placeholder'=>'Enter Email')) }}
					@if ($errors->has('email'))
					<span class="invalid-feedback error" role="alert">
						<strong>{{ $errors->first('email') }}</strong>
					</span>
					@endif
				</div>
			</div>

			<div class="form-group">
			<div class="col-sm-8 clearValidation2">
                                <label for="phone">Enter Phone No. <span class="red_lab"> *</span></label>
                                <div>
									 <?php $temp = explode("-", $authDetail->phone_number);
									$temp[0]	=	'+'.$temp[0];
                                    ?>
                                    <div class="col-xs-3 pl-0">
                                        {{ Form::select("contry_code",$phonecode,$temp[0], ['class'=>'form-control']) }}
                                    </div>

                                    <div class="col-xs-9">
                                        {{ Form::text('phone_number',@$temp[1],['class' => 'form-control', 'placeholder' => "Phone Number",'required'=>'required']) }}
                                    </div>
                                </div>
                                @if ($errors->has('phone_number'))
                                <span class="invalid-feedback " role="alert">
                                    <strong>{{ $errors->first('phone_number') }}</strong>
                                </span>
                                @endif
					</div>
                            </div>


			<!-- <div class="form-group">
				<div class="col-sm-3 upload_img">
					<label >Profile Picture</label>
					<input data-preview="#preview" name="image" type="file" id="imageInput" accept="image/*">
					@if ($errors->has('image'))
					<span class="invalid-feedback error" role="alert">
						<strong>{{ $errors->first('image') }}</strong>
					</span>
					@endif

					@if(!empty($authDetail->image))
					<label class="exist_image">Existing Image</label>
					<div class="old_img">
						<img src="{{ url($authDetail->image) }}" width="100">
					</div>
					@endif
				</div>
				<div class="form-group">
					<div class="col-sm-2">
					<label class='image-preview'>Image preview</label>
					<img id="image-preview" class="image-preview" alt="Image Preview" class="img-fluid rounded-circle" width="150px">
					</div>
				</div>
			</div> -->

			<div class="box-footer">
				<button type="submit" class="btn btn-primary">Submit</button>
				<a href="{{ Route('admin.dashboard') }}" class="btn btn-primary">Back</a>
			</div>
		</div>

		{!! Form::close() !!}
	</div>
	</div>
	</div>
</section>



<script>
	$(function() {
		window.formReference = $("#editProfileForm").validate({
			rules:{
				first_name:{
					required: true,
					minlength:2,
					maxlength:30,
				},
				last_name:{
					required: true,
					minlength:2,
					maxlength:30,
				},
				email:{
					required: true,
					email: true,
					maxlength:100
				},
				phone_number:{
					required: true,
					number:true,
					minlength:6,
					maxlength:12,
					onlyInteger:true
				},
				'image':{
						 extension: "jpeg|png|jpg|JPEG|PNG|JPG",
						 filesize: 1,
				},
			},
			messages: {
				first_name: "Please enter first name (minimum 2 characters and maximum 30 characters).",
				last_name: "Please enter last name (minimum 2 characters and maximum 30 characters).",
				email: "Please enter a valid email.",
				phone_number:{minlength: "Please enter phone number (minimum 6 digits and maximum 12 digits).",maxlength: "Please enter phone number (minimum 6 digits and maximum 12 digits)."},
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
		checkImage(false,'#editProfileForm');
	});
	$("#imageInput").change(function(e) {
		checkImage(true,'#editProfileForm');
	});

</script>
@endsection
