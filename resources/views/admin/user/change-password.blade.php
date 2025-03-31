@extends('admin.layouts.default_layout') 
@section('content')
<div class="header"> 
  <h1 class="page-header">
  </h1>
  <ol class="breadcrumb">
  	<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
    <li class="active">Change Password</li>
  </ol>         
</div>
	<section id="page-inner">
		<div class="row">
			<div class="col-md-12">
				<div class="panel panel-default">
					<div class="panel-heading">
                        <div class="card-title">
                            <div class="title">Change Password</div>
                        </div>
                    </div>
					{!! Form::open(array('route' => 'update-password','method'=>'POST' ,'enctype' => 'multipart/form-data','class'=>'form-horizontal', 'id'=>'changePwdForm' )) !!}
						<div class="panel-body">
							<div class="form-group">
								<div class="col-sm-8">
									<label for="exampleInputEmail1">Current Password<span class="red_lab"> *</span></label>
									<input class="form-control" id="current" placeholder="Enter Current Password" name="current_password" type="password" value="{{ old('current_password')}}">
									@if ($errors->has('current_password'))
										<span class="invalid-feedback" role="alert" >
											<strong>{{ $errors->first('current_password') }}</strong>
										</span>
									@endif
									<i class="fa fa-eye form-control-feedback cp eye-icon-fa" id="togglePassword"></i>
								</div>
							</div>
							<div class="form-group">
								<div class="col-sm-8">
									<label for="exampleInputEmail1">New Password<span class="red_lab"> *</span></label>
									<input class="form-control clearValidation" id="newPass" placeholder="Enter New Password" name="new_password" type="password" value="{{ old('new_password')}}">
									@if ($errors->has('new_password'))
										<span class="invalid-feedback" role="alert" >
											<strong>{{ $errors->first('new_password') }}</strong>
										</span>
									@endif
									<i class="fa fa-eye form-control-feedback cp eye-icon-fa" id="togglePassword2"></i>
								</div>
							</div>
							<div class="form-group">
								<div class="col-sm-8">
									<label for="exampleInputEmail1">Confirm Password<span class="red_lab"> *</span></label>
									<input class="form-control" id="confirmNewPass" placeholder="Enter Confirm Password" name="confirm_password" type="password" value="{{ old('confirm_password')}}">
									@if($errors->has('confirm_password'))
										<span class="invalid-feedback" role="alert" >
											<strong>{{ $errors->first('confirm_password') }}</strong>
										</span>
									@endif
									<i class="fa fa-eye form-control-feedback cp eye-icon-fa" id="togglePassword3"></i>
								</div>
							</div>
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
			// Form Validation
			$("#changePwdForm").validate({			
				rules:{
					current_password: {
						required: true,
						rule_password: true,
						maxlength: 30
					},
					new_password: {
						required: true,
						rule_password: true,
						maxlength: 30
					},
					confirm_password: {
						required: true,
						rule_password: true,
						maxlength: 30,
						equalTo : "#newPass",
					},
				},
				messages: {
					//current_password: "Please enter your current password.",
					'confirm_password':  {
							equalTo: "New password and confirm password doesn't matched.",
						},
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
				// Make sure the form is submitted to the destination defined
				// in the "action" attribute of the form when valid
				/*submitHandler: function(form) {
				}*/
				
			});
	});
</script>
	
		<script>
			var togglePassword = document
				.querySelector('#togglePassword');
			var password = document.querySelector('#current');
			togglePassword.addEventListener('click', () => {
				// Toggle the type attribute using
				// getAttribure() method
				var type = password
					.getAttribute('type') === 'password' ?
					'text' : 'password';
				var cls = password
					.getAttribute('type') === 'password' ?
					'fa-eye-slash' : 'fa-eye';
				password.setAttribute('type', type);
				// Toggle the eye and bi-eye icon
				document.getElementById("togglePassword").classList.remove('fa-eye');
				document.getElementById("togglePassword").classList.remove('fa-eye-slash');
				document.getElementById("togglePassword").classList.add(cls);
			});
			
			var togglePassword2 = document
				.querySelector('#togglePassword2');
			var password2 = document.querySelector('#newPass');
			togglePassword2.addEventListener('click', () => {
				// Toggle the type attribute using
				// getAttribure() method
				var type2 = password2
					.getAttribute('type') === 'password' ?
					'text' : 'password';
				var cls2 = password2
					.getAttribute('type') === 'password' ?
					'fa-eye-slash' : 'fa-eye';
				password2.setAttribute('type', type2);
				// Toggle the eye and bi-eye icon
				document.getElementById("togglePassword2").classList.remove('fa-eye');
				document.getElementById("togglePassword2").classList.remove('fa-eye-slash');
				document.getElementById("togglePassword2").classList.add(cls2);
			});
			
			var togglePassword3 = document
				.querySelector('#togglePassword3');
			var password3 = document.querySelector('#confirmNewPass');
			togglePassword3.addEventListener('click', () => {
				// Toggle the type attribute using
				// getAttribure() method
				var type3 = password3
					.getAttribute('type') === 'password' ?
					'text' : 'password';
				var cls3 = password3
					.getAttribute('type') === 'password' ?
					'fa-eye-slash' : 'fa-eye';
				password3.setAttribute('type', type3);
				// Toggle the eye and bi-eye icon
				document.getElementById("togglePassword3").classList.remove('fa-eye');
				document.getElementById("togglePassword3").classList.remove('fa-eye-slash');
				document.getElementById("togglePassword3").classList.add(cls3);
			});
			
			
		</script>
		
		
@endsection