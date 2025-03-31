@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
	<h1 class="page-header">
	</h1>
	<ol class="breadcrumb">
		<li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
		<li><a href="{{route('SubscriptionPlan.index')}}">Subscription</a></li>
		<li class="active">{{ trans("Edit") }}</li>
	</ol>

</div>
<div id="page-inner">


	<div class="row">
		<div class="col-xs-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<div class="card-title">
						<div class="title">Edit Subscription Plan</div>
					</div>
				</div>
				<div class="panel-body">

					{{ Form::model($data,['id'=>'subscriptionForm','role' =>'form','url'=>'admin/subscription-plans/update-subscription/'.$data->id,'enctype' => 'multipart/form-data']) }}
					<div class="row">
						<div class="col-md-6">
							<div class="form-group clearValidation">
								<label for="plan_name">Plan Name <span class="red_lab"> *</span></label>
								{{ Form::text('plan_name',null,['class' => 'form-control ', 'placeholder' => "Name","required"=>"required"]) }}
								@if ($errors->has('plan_name'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('plan_name') }}</strong>
								</span>
								@endif
							</div>
						</div>


						<div class="col-md-6">
							<div class="form-group">
								<label for="price">Amount <span class="red_lab"> *</span></label>
								{{ Form::number('price',null,['class' => 'form-control','id' => 'price', 'placeholder' => "Amount","required"=>"required"]) }}
								@if ($errors->has('price'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('price') }}</strong>
								</span>
								@endif
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="validity">Duration (In Days) <span class="red_lab"> *</span></label>
								{{ Form::number('validity',null,['class' => 'form-control','id' => 'validity', 'placeholder' => "Duration (In Days)"]) }}
								@if ($errors->has('validity'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('validity') }}</strong>
								</span>
								@endif
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label for="description">Description <span class="red_lab"> *</span></label>
								{{ Form::text('description',null,['class' => 'form-control', 'placeholder' => "Description"]) }}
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
								<label for="description">Premium Feature 1 <span class="red_lab"> *</span></label>
								{{ Form::text('premium_feature_1',null,['class' => 'form-control', 'placeholder' => "Premium Feature 1"]) }}
								@if ($errors->has('premium_feature_1'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('premium_feature_1') }}</strong>
								</span>
								@endif
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label for="description">Premium Feature 2 <span class="red_lab"> *</span></label>
								{{ Form::text('premium_feature_2',null,['class' => 'form-control', 'placeholder' => "Premium Feature 2"]) }}
								@if ($errors->has('premium_feature_2'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('premium_feature_2') }}</strong>
								</span>
								@endif
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="description">Premium Feature 3 <span class="red_lab"> *</span></label>
								{{ Form::text('premium_feature_3',null,['class' => 'form-control', 'placeholder' => "Premium Feature 3"]) }}
								@if ($errors->has('premium_feature_3'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('premium_feature_3') }}</strong>
								</span>
								@endif
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label for="description">Premium Feature 4 <span class="red_lab"> *</span></label>
								{{ Form::text('premium_feature_4',null,['class' => 'form-control', 'placeholder' => "Premium Feature 4"]) }}
								@if ($errors->has('premium_feature_4'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('premium_feature_4') }}</strong>
								</span>
								@endif
							</div>
						</div>

					</div>
					
					<div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="description">Android Product Id <span class="red_lab"> *</span></label>
								{{ Form::text('pid_anrdoid',null,['class' => 'form-control', 'placeholder' => "Android Product Id"]) }}
								@if ($errors->has('pid_anrdoid'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('pid_anrdoid') }}</strong>
								</span>
								@endif
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label for="description">iOS Product Id <span class="red_lab"> *</span></label>
								{{ Form::text('pid_ios',null,['class' => 'form-control', 'placeholder' => "iOS Product Id"]) }}
								@if ($errors->has('pid_ios'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('pid_ios') }}</strong>
								</span>
								@endif
							</div>
						</div>

					</div>
					
					<div class="row">
						<div class="col-md-12">
							<div class="form-group">
								<button type="submit" class="btn btn-primary">Submit</button>
								<a href="{{ route('SubscriptionPlan.index')}}" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>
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
		window.formReference = $("#subscriptionForm").validate({			
			rules:{
				plan_name:{
					required: true,
					minlength:2,
					maxlength:30,
					notNumber:true
				},
				price:{
					required: true,
					number:true,					
					range: ['0.1', 100000]
				},
				validity:{
					required: true,
					number:true,
					minlength:1,
					maxlength:4,
					min:1,
					onlyInteger:true
				},
				description:{
					required: true,
					minlength:2,
					maxlength:100,
				},
				premium_feature_1:{
					required: true,
					minlength:2,
					maxlength:100,
					notNumber:true
				},
				premium_feature_2:{
					required: true,
					minlength:2,
					maxlength:100,
					notNumber:true
				},
				premium_feature_3:{
					required: true,
					minlength:2,
					maxlength:100,
					notNumber:true
				},
				premium_feature_4:{
					required: true,
					minlength:2,
					maxlength:100,
					notNumber:true
				},
				
			},
			messages: {
				plan_name: {minlength:"Please enter (minimum 2 characters and maximum 30 characters).",maxlength:"Please enter (minimum 2 characters and maximum 30 characters)."},
				validity:{min:'Please enter a value greater than or equal to 1.',minlength:'Please enter (minimum 1 digit and maximum 4 digits).',maxlength:'Please enter (minimum 1 digit and maximum 4 digits).'},
				price:{min:'Please enter a value greater than or equal to 1.',minlength:'Please enter (minimum 1 digit and maximum 6 digits).',maxlength:'Please enter (minimum 1 digit and maximum 6 digits).'},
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