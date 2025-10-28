@extends('admin.layouts.default_layout')
@section('content')
<script type="text/javascript" src="https://cdn.ckeditor.com/4.4.7/full/ckeditor.js"></script>
<div class="header">
	<h1 class="page-header">

	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active"><a href="{{ route('dropdown_index',['name'=>$type]) }}" >{{ ucwords(str_replace('_', ' ', Str::singular($type))) }} </a></li>
        <li class="active">{{ trans("Add") }}</li>
	</ol>
</div>
<section id="page-inner">
	<div class="row">
		<div class="col-md-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<div class="card-title">
						<div class="title">Add {{ ucwords(str_replace('_', ' ', Str::singular($type))) }}</div>
					</div>
				</div>
				{!! Form::open(['role' => 'form','class' => 'form-horizontal','id'=>'dropDownForm']) !!}

				<div class="panel-body">
					<div class="form-group">
						<div class="col-sm-8 clearValidation">
							<label for="exampleInputEmail1">Name<span class="red_lab"> *</span></label>
							{{ Form::text('name', '' , array('class' => 'form-control ','placeholder'=>'Name','required'=>'required')) }}
							@if ($errors->has('name'))
							<span class="invalid-feedback" role="alert">
								<strong>{{ $errors->first('name') }}</strong>
							</span>
							@endif
						</div>
					</div>

					<div class="box-footer">
						<button type="submit" class="btn btn-primary">Submit</button>
						<a href="{{ url('/admin/dropdown/index/'.$type) }}" class="btn btn-default">{{ trans("Cancel") }}</a>
					</div>
				</div>
				{!! Form::close() !!}
			</div>
		</div>
	</div>
</section>
<?php $constant = ''; ?>
<!--<script type="text/javascript" src="{{ asset('public/assets/bower_components/ckeditor/ckeditor.js') }}"></script>-->

<script>		
	$(function() {
    // Form Validation
    window.formReference = $("#dropDownForm").validate({
        rules: {
            name: {
                required: true,
                minlength: 2,
                maxlength: 30,
                notNumber: true
            },
        },
        messages: {
            name: {
                required: "Please enter name.",
                minlength: "Please enter name (minimum 2 characters and maximum 30 characters).",
                maxlength: "Please enter name (minimum 2 characters and maximum 30 characters)."
            },
        },
        errorClass: "help-inline",
        errorElement: "span",
        highlight: function(element, errorClass, validClass) {
            $(element).parents('.form-group').addClass('error');
        },
        unhighlight: function(element, errorClass, validClass) {
            $(element).parents('.form-group').removeClass('error');
            $(element).parents('.form-group').addClass('success');
        },
    });
});

</script>
@endsection
