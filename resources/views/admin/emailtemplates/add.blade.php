@extends('admin.layouts.default_layout') 
@section('content')
<script type="text/javascript" src="https://cdn.ckeditor.com/4.4.7/full/ckeditor.js"></script>

    <section class="content-header">
      <h1>
     		Add Email Template
      </h1>
      <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Add Email Template</li>
      </ol>
    </section>
	<section class="content">
		<div class="row">
			<div class="col-md-12">
				<div class="box">
					<div class="box-header with-border">
					</div>
					 {!! Form::open(['role' => 'form','route' => 'EmailTemplate.add','class' => 'form-horizontal']) !!}
                       
						<div class="box-body">
							<div class="form-group">
								<div class="col-sm-8">
									<label for="exampleInputEmail1">Name<span class="red"> *</span></label>
									{{ Form::text('name', '' , array('class' => 'form-control','placeholder'=>'Name')) }}
									@if ($errors->has('name'))
										<span class="invalid-feedback" role="alert" >
											<strong>{{ $errors->first('name') }}</strong>
										</span>
									@endif
							   </div>
							</div>
							<div class="form-group">
								<div class="col-sm-8">
									<label for="exampleInputEmail1">Subject<span class="red"> *</span></label>
									{{ Form::text('subject' ,'' , array('class' => 'form-control','placeholder'=>'Subject')) }}
									@if ($errors->has('subject'))
										<span class="invalid-feedback" role="alert" >
											<strong>{{ $errors->first('subject') }}</strong>
										</span>
									@endif
								</div>
							</div>
							<div class="form-group">
								<div class="col-sm-8">
									<label for="exampleInputEmail1">Email Type<span class="red"> *</span></label>
									{{ Form::select('email_type', [' '=>'Select Email Type']+$email_type,'', ['class' => 'form-control','onchange'=>'constant()','id'=>'action']) }}
									@if ($errors->has('email_type'))
										<span class="invalid-feedback" role="alert" >
											<strong>{{ $errors->first('email_type') }}</strong>
										</span>
									@endif
								</div>
							</div>
							<div class="form-group">
								<div class="col-sm-4">
									<label for="exampleInputEmail1">Constant<span class="red"> *</span></label>
									{{ Form::select('constants', array(),'', [' ' => 'Select one','class' => 'form-control','id'=>'constants']) }}
									@if ($errors->has('constants'))
										<span class="invalid-feedback" role="alert" >
											<strong>{{ $errors->first('constants') }}</strong>
										</span>
									@endif
								</div>
								<div class="col-sm-4">
									<label for="exampleInputEmail1"><span class="red"></span></label>
									<a onclick = "InsertHTML()" href="javascript:void(0)" href="{{ route('user.add-user') }}" style="margin-top: 7%;" class="btn btn-primary">Insert</a>
								</div>
							</div>
							<div class="form-group">
								<div class="col-sm-8">
									<label for="exampleInputEmail1">Email Body<span class="red"> *</span></label>
									{{ Form::textarea("email_body",'', ['class' => 'form-control','id' => 'body']) }}
									@if ($errors->has('email_body'))
										<span class="invalid-feedback" role="alert" >
											<strong>{{ $errors->first('email_body') }}</strong>
										</span>
									@endif
								</div>
							</div>
							<div class="box-footer">
								<button type="submit" class="btn btn-primary">Submit</button>
								<a href="{{ route('EmailTemplate.add') }}" class="btn btn-primary">Reset</a>
							</div>
						</div>
					{!! Form::close() !!}
				</div>
			</div>
		</div>
	</section>
	<?php  $constant = ''; ?>
	<!--<script type="text/javascript" src="{{ asset('public/assets/bower_components/ckeditor/ckeditor.js') }}"></script>-->

	<script type="text/javascript">
		$(document).ready(function(){
			CKEDITOR.replace('body', {
				allowedContent: true,
				height: 320
			});

			var myText = '<?php  echo $constant; ?>';
			$(function(){
				constant();
			});
		});

		/* this function used for  insert contant, when we click on  insert variable button */
	    function InsertHTML() {
			var strUser = $("#constants").val();
			console.log(strUser);
			
			if(strUser != ''){
				var newStr = strUser;
				var oEditor = CKEDITOR.instances["body"] ;
				oEditor.insertHtml(newStr) ;	
			}
		}


	    /* this function used for get constant,define in email template*/
		function constant() {
			var constant = document.getElementById("action").value;
				$.ajax({
					headers: {
						'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
					},
					url: "<?php echo URL::to('admin/email-manager/get-constant')?>",
					type: "POST",
					data: { constant: constant},
					dataType: 'public/json',
					success: function(r){
						$('#constants').empty();
						$('#constants').append( '<option value="">-- Select --</option>' );
						$.each(r, function(val, text) {
							var sel ='';
							/*if(myText == text)
							 {
							   sel ='selected="selected"';
							 }*/
							 
							$('#constants').append( '<option value="'+text+'" '+sel+'>'+text+'</option>');
						});	
				   }
				});
			return false; 
		}	
	</script> 
@endsection