@extends('admin.layouts.default_layout')
@section('content')
<script type="text/javascript" src="https://cdn.ckeditor.com/4.4.7/full/ckeditor.js"></script>
<div class="header">
	<h1 class="page-header">

	</h1>
	<ol class="breadcrumb">
		<li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
		<li class="active">Edit Email Template</li>
	</ol>
</div>
<section id="page-inner">
	<div class="row">
		<div class="col-md-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<div class="card-title">
						<div class="title">Edit Email Template</div>
					</div>
				</div>
				{!! Form::model($emailTemplate,['role' => 'form','url' => 'admin/email-manager/edit-template/'.$emailTemplate->id,'class' => 'form-horizontal','id'=>'templateForm']) !!}
				<div class="panel-body">
					<div class="form-group clearValidation <?php echo ($errors->first('name')) ? 'has-error' : ''; ?>">
						<div class=" col-sm-8">
							<label for="exampleInputEmail1">Name<span class="red_lab"> *</span></label>
							{{ Form::text('name',null , array('class' => 'form-control','placeholder'=>'Name','required'=>'required','readonly'=>true)) }}
							@if ($errors->has('name'))
							<div class="error-message help-inline">
								<span class="invalid-feedback" role="alert">
									<strong>{{ $errors->first('name') }}</strong>
								</span>
							</div>
							@endif
						</div>
					</div>

					<div class="form-group <?php echo ($errors->first('subject')) ? 'has-error' : ''; ?>">
						<div class="col-sm-8">
							<label for="exampleInputEmail1">Subject<span class="red_lab"> *</span></label>
							{{ Form::text('subject' ,null, array('class' => 'form-control','placeholder'=>'Subject','required'=>'required')) }}
							@if ($errors->has('subject'))
							<span class="invalid-feedback" role="alert">
								<strong>{{ $errors->first('subject') }}</strong>
							</span>
							@endif
						</div>
					</div>
					<!-- <div class="form-group <?php //echo ($errors->first('email_type')) ? 'has-error' : '';
												?>">
						<div class="col-sm-8">
							<label for="exampleInputEmail1">Email Type<span class="red_lab"> *</span></label>
							{{ Form::select('email_type', [' '=>'Select']+$Action_options,null, ['class' => 'form-control','onchange'=>'constant()','id'=>'action','disabled'=>'disabled']) }}
							@if ($errors->has('email_type'))
							<span class="invalid-feedback" role="alert">
								<strong>{{ $errors->first('email_type') }}</strong>
							</span>
							@endif
						</div>
					</div> -->
					<div class="form-group <?php echo ($errors->first('email_body')) ? 'has-error' : ''; ?>">
						<div class="col-sm-8">
							<label for="exampleInputEmail1">Email Body<span class="red_lab"> *</span></label>
							{{ Form::textarea("email_body",null, ['class' => 'form-control','id' => 'body']) }}
							@if ($errors->has('email_body'))
							<span class="invalid-feedback" role="alert">
								<strong>{{ $errors->first('email_body') }}</strong>
							</span>
							@endif
						</div>
					</div>
					<div class="box-footer">
						<button type="submit" class="btn btn-primary">Submit</button>
						<a href="{{ Route('EmailTemplate.index') }}" class="btn btn-primary">Back</a>
					</div>
				</div>
				{!! Form::close() !!}
			</div>
		</div>
	</div>
</section>
<?php $constant = ''; ?>

<script type="text/javascript">
	$(function() {
		// Form Validation
		window.formReference = $("#templateForm").validate({
			rules: {
				name: {
					required: true,
					minlength: 2,
					maxlength: 30,
					notNumber: true,

				},
				subject: {
					required: true,
					minlength: 2,
					maxlength: 30,
					notNumber: true,

				},

				email_body: {
					required: true
				}

			},
			messages: {
				name: {
					minlength: "Please enter (minimum 2 characters and maximum 30 characters).",
					maxlength: "Please enter (minimum 2 characters and maximum 30 characters).",

				},
				subject: {
					minlength: "Please enter (minimum 2 characters and maximum 30 characters).",
					maxlength: "Please enter (minimum 2 characters and maximum 30 characters).",

				},
			},
			errorClass: "help-inline",
			errorElement: "span",
			highlight: function(element, errorClass, validClass) {
				$(element).parents('.form-group').addClass('error');
				//$('.invalid-feedback').hide();
			},
			unhighlight: function(element, errorClass, validClass) {
				$(element).parents('.form-group').removeClass('error');
				$(element).parents('.form-group').addClass('success');
			},
		});
	});
	$(document).ready(function() {
		
		CKEDITOR.replace('body', {
			allowedContent: true,
			height: 320
		});

		var myText = '<?php echo $constant; ?>';
		$(function() {
			constant();
		});
	});

	/* this function used for  insert contant, when we click on  insert variable button */
	function InsertHTML() {
		var strUser = $("#constants").val();
		console.log(strUser);

		if (strUser != '') {
			var newStr = strUser;
			var oEditor = CKEDITOR.instances["body"];
			oEditor.insertHtml(newStr);
		}
	}


	/* this function used for get constant,define in email template*/
	function constant() {
		var constant = document.getElementById("action").value;
		$.ajax({
			headers: {
				'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
			},
			url: "<?php echo URL::to('admin/email-manager/get-constant') ?>",
			type: "POST",
			data: {
				constant: constant
			},
			dataType: 'public/json',
			success: function(r) {
				$('#constants').empty();
				$('#constants').append('<option value="">-- Select --</option>');
				$.each(r, function(val, text) {
					var sel = '';
					/*if(myText == text)
					 {
					   sel ='selected="selected"';
					 }*/

					$('#constants').append('<option value="' + text + '" ' + sel + '>' + text + '</option>');
				});
			}
		});
		return false;
	}
</script>
@endsection