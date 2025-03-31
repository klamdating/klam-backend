@extends('admin.layouts.admin-login')

@section('content')
<div class="panel-heading">
      <div class="card-title">
          <div class="title">Reset Password</div>
      </div>
  </div>
<div class="panel-body">
	{!! Form::open(['role' => 'form','class'=>'pwdForm','route' => 'saveResetPassword','id'=>'resetPassword']) !!}
	{{ Form::hidden('validate_string',$validate_string, []) }}	 
		<div class="form-group has-feedback">
			{{ Form::password('new_password',  ['id' => 'new_password','placeholder' => 'New Password', 'class' => 'form-control clearValidationPassword','id'=>'new_password','required'=>'required','autocomplete'=>'off']) }}
			@if ($errors->has('new_password'))
				<span class="invalid-feedback login-error-font-size" role="alert">
					<strong>{{ $errors->first('new_password') }}</strong>
				</span>
			@endif
		<i class="fa fa-eye form-control-feedback eye-icon-fa" id="togglePassword2"></i>
		</div>
		<div class="form-group has-feedback">
		   {{ Form::password('new_password_confirmation', ['id' => 'new_password_confirmation','placeholder' => 'Confirm Password', 'class' => 'form-control clearValidationPassword','id'=>'new_password_confirmation']) }}
			@if ($errors->has('new_password_confirmation'))
				<span class="invalid-feedback login-error-font-size" role="alert">
					<strong>{{ $errors->first('new_password_confirmation') }}</strong>
				</span>
			@endif
		<i class="fa fa-eye form-control-feedback eye-icon-fa" id="togglePassword"></i>
		</div>
		<div class="row">
        <div class="col-xs-4">
           <input type="submit" class="btn btn-primary btn-block btn-flat" value="{{ __('Submit') }}">
        </div>
      </div>
	  
	  
	   

		
		<script>
		
			$(function() {	
				$("#resetPassword").validate(
					{
						rules: {							
							'new_password': {
								required: true,
								rule_password: true,
								maxlength: 30
							},
							'new_password_confirmation': {
								required: true,
								rule_password: true,
								maxlength: 30,
								equalTo : "#new_password",
							},
							
						},
						messages: {
							'new_password_confirmation':  {
								equalTo: "New Password and confirm new password doesn't matched.",
							}
						},
						highlight:function(element, errorClass, validClass) {
							//$('.invalid-feedback').hide();
						}
					}
				)
			});


			var togglePassword = document
				.querySelector('#togglePassword');
			var password = document.querySelector('#new_password_confirmation');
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
			var password2 = document.querySelector('#new_password');
			togglePassword2.addEventListener('click', () => {
				// Toggle the type attribute using
				// getAttribure() method
				var type2 = password2
					.getAttribute('type') === 'password' ?
					'text' : 'password';
				var cls2 = password
					.getAttribute('type') === 'password' ?
					'fa-eye-slash' : 'fa-eye';
				password2.setAttribute('type', type2);
				// Toggle the eye and bi-eye icon
				document.getElementById("togglePassword2").classList.remove('fa-eye');
				document.getElementById("togglePassword2").classList.remove('fa-eye-slash');
				document.getElementById("togglePassword2").classList.add(cls2);
			});
		</script>
	  
	{!! Form::close() !!}
</div>
@stop