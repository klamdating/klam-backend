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
			<span id="togglePassword2"><em class="fa fa-eye-slash form-control-feedback eye-icon-fa password-eye"></em></span>
		</div>
		<div class="form-group has-feedback">
		   {{ Form::password('new_password_confirmation', ['id' => 'new_password_confirmation','placeholder' => 'Confirm Password', 'class' => 'form-control clearValidationPassword','id'=>'new_password_confirmation']) }}
			@if ($errors->has('new_password_confirmation'))
				<span class="invalid-feedback login-error-font-size" role="alert">
					<strong>{{ $errors->first('new_password_confirmation') }}</strong>
				</span>
			@endif
			<span id="togglePassword"><em class="fa fa-eye-slash form-control-feedback eye-icon-fa password-eye1"></em></span>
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


		</script>
	  	<script>
		$(document).ready(function() {



			$('#togglePassword').click(function() {

				const password = $('#new_password_confirmation');

				const type = password.prop('type') === 'password' ? 'text' : 'password';

				const cls = password.prop('type') === 'password' ? 'fa-eye' : 'fa-eye-slash';

				password.prop('type', type);

				$('.password-eye1').removeClass('fa-eye fa-eye-slash').addClass(cls);

			});



			$('#togglePassword2').click(function() {

				const password = $('#new_password');

				const type = password.prop('type') === 'password' ? 'text' : 'password';

				const cls = password.prop('type') === 'password' ? 'fa-eye' : 'fa-eye-slash';

				password.prop('type', type);

				$('.password-eye').removeClass('fa-eye fa-eye-slash').addClass(cls);

			});





		});
	</script>
	{!! Form::close() !!}
</div>
@stop