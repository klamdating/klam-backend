@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
	<h1 class="page-header">
	</h1>
	<ol class="breadcrumb">
		<li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
		<li><a href="{{route('SubscriptionPlan.index')}}">Subscription</a></li>
		<li class="active">{{ trans("Add") }}</li>
	</ol>
</div>
<div id="page-inner">

	<div class="row">
		<div class="col-xs-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<div class="card-title">
						<div class="title">Add Subscription Plan</div>
					</div>
				</div>
				<div class="panel-body">
					{{ Form::open(['id'=>'subscriptionForm','role' =>'form','route'=>'admin.SubscriptionPlan.save','enctype' => 'multipart/form-data']) }}
					<div class="row">
						<div class="col-md-6">
							<div class="clearValidation form-group <?php echo ($errors->first('plan_name')) ? 'has-error' : ''; ?>"">
                            <label for=" plan_name">Plan Name <span class="red_lab"> *</span></label>
								{{ Form::text('plan_name',old('plan_name'),['class' => 'form-control clearValidation','maxlength'=>'150', 'placeholder' => "Subscription Name","required"=>"required"]) }}
								@if ($errors->has('plan_name'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('plan_name') }}</strong>
								</span>
								@endif
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group <?php echo ($errors->first('price')) ? 'has-error' : ''; ?>"">
                            <label for=" price">Amount <span class="red_lab"> *</span></label>
								{{ Form::number('price','',['class' => 'form-control','maxlength'=>'150', 'placeholder' => "Amount","id"=>"price","required"=>"required"]) }}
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
							<div class="form-group <?php echo ($errors->first('validity')) ? 'has-error' : ''; ?>"">
                            <label for=" validity"> Duration (In Days)<span class="red_lab"> *</span></label>
								{{ Form::number('validity',old('validity'),['class' => 'form-control','maxlength'=>'150', 'placeholder' => "Duration (In Days)","required"=>"required"]) }}
								@if ($errors->has('validity'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('validity') }}</strong>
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
							<div class="form-group <?php echo ($errors->first('match_profile')) ? 'has-error' : ''; ?>"">
                            <label for=" match_profile">Match Profile <span class="red_lab"> *</span></label>
								{{ Form::text('match_profile',old('match_profile'),['class' => 'form-control','maxlength'=>'150', 'placeholder' => "Match Profile","required"=>"required"]) }}
								@if ($errors->has('match_profile'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('match_profile') }}</strong>
								</span>
								@endif
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group <?php echo ($errors->first('unmatch_profile')) ? 'has-error' : ''; ?>"">
                            <label for=" unmatch_profile">Unmatch Profile <span class="red_lab"> *</span></label>
								{{ Form::text('unmatch_profile',old('unmatch_profile'),['class' => 'form-control','maxlength'=>'150', 'placeholder' => "Unmatch Profile","required"=>"required"]) }}
								@if ($errors->has('unmatch_profile'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('unmatch_profile') }}</strong>
								</span>
								@endif
							</div>
						</div>
						</div>
						<div class="row">
						<div class="col-md-6">
							<div class="form-group <?php echo ($errors->first('remove_profile')) ? 'has-error' : ''; ?>"">
                            <label for=" remove_profile">Remove Profile <span class="red_lab"> *</span></label>
								{{ Form::text('remove_profile',old('remove_profile'),['class' => 'form-control','maxlength'=>'150', 'placeholder' => "Remove Profile","required"=>"required"]) }}
								@if ($errors->has('remove_profile'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('remove_profile') }}</strong>
								</span>
								@endif
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label for="description">Dates Arranged at any one time <span class="red_lab"> *</span></label>
								{{ Form::text('date_arrange_at_a_time',null,['class' => 'form-control', 'placeholder' => "Dates Arranged at any one time"]) }}
								@if ($errors->has('date_arrange_at_a_time'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('date_arrange_at_a_time') }}</strong>
								</span>
								@endif
							</div>
						</div>
                    </div>

                    <div class="row">
						<div class="col-md-6">
							<div class="form-group">
								<label for="description">Reschedule Date <span class="red_lab"> *</span></label>
								{{ Form::text('reschedule_date',null,['class' => 'form-control', 'placeholder' => "Reschedule Date"]) }}
								@if ($errors->has('reschedule_date'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('reschedule_date') }}</strong>
								</span>
								@endif
							</div>
						</div>


						<div class="col-md-6">
							<div class="form-group <?php echo ($errors->first('question_card')) ? 'has-error' : ''; ?>"">
                            <label for=" question_card">Question Cards <span class="red_lab"> *</span></label>
								{{ Form::text('question_card',old('question_card'),['class' => 'form-control','maxlength'=>'150', 'placeholder' => "Question Cards","required"=>"required"]) }}
								@if ($errors->has('question_card'))
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('question_card') }}</strong>
								</span>
								@endif
							</div>
						</div>
						</div>


						<div class="row">
							<div class="col-md-6">
								<div class="form-group">
									<label for="description">Change Current Location <span class="red_lab"> *</span></label>
									{{ Form::text('change_location',null,['class' => 'form-control', 'placeholder' => "Change Current Location"]) }}
									@if ($errors->has('change_location'))
									<span class="invalid-feedback" role="alert">
										<strong>{{ $errors->first('change_location') }}</strong>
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
					range: ['0', 100000]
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
				match_profile:{
					required: true,
					minlength:1,
					maxlength:100,
				},
				unmatch_profile:{
					required: true,
					minlength:1,
					maxlength:100,
				},
				remove_profile:{
					required: true,
					minlength:1,
					maxlength:100,
				},
				question_card:{
					required: true,
					minlength:1,
					maxlength:100,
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
