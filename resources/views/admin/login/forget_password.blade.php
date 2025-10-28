@extends('admin.layouts.admin-login')
@section('content')
<div class="panel-heading">
      <div class="card-title">
          <div class="title">Forgot Password</div>
      </div>
  </div>
<div class="panel-body">
	{!! Form::open(['role' => 'form','route' => 'sendPassword','id' => 'forgotPassword','class'=>'pwdForm']) !!}
		<div class="form-group has-feedback">
			{{ Form::email('email', null, ['placeholder' => 'Email address','class'=>'form-control','required'=>'required']) }}
			@if ($errors->has('email'))
				<span class="invalid-feedback login-error-font-size" role="alert">
					<strong>{{ $errors->first('email') }}</strong>
				</span>
			@endif
		<span class="glyphicon glyphicon-envelope form-control-feedback"></span>
		</div>
		<div class="row">
        <div class="col-xs-4">
           <input type="submit" class="btn btn-primary btn-block btn-flat" value="{{ __('Submit') }}">
        </div>
      </div>
      <br/>
      <a href="{{ route('login') }}">Back to login</a><br>
	{!! Form::close() !!}
</div>
<script>
	$(function() {	
		$("#forgotPassword").validate({highlight:function(element, errorClass, validClass) {
							//$('.invalid-feedback').hide();
						}});
	});

</script>


 @endsection
