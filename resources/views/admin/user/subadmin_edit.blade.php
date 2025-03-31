@extends('admin.layouts.default_layout')
@section('content')




<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
        <li><a href="{{route('admin.listSubadmin')}}">Sub-Admin</a></li>
        <li class="active">{{ trans("Edit") }}</li>
    </ol>


</div>


<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Edit Sub-Admin</div>
                    </div>
                </div>
                <div class="panel-body">
                    {{ Form::model($data,['role' =>'form','url'=>'admin/sub-admin/updateUser/'.$data->id,'enctype' => 'multipart/form-data', 'id'=>'subAdminForm']) }}

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="first_name">First Name <span class="red_lab"> *</span></label>
                                {{ Form::text('first_name',$data->first_name,['class' => 'form-control', 'placeholder' => "First Name",'required'=>'required']) }}
                                @if ($errors->has('first_name'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('first_name') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="last_name">Last Name <span class="red_lab"> *</span></label>
                                {{ Form::text('last_name',$data->last_name,['class' => 'form-control', 'placeholder' => "Last Name",'required'=>'required']) }}
                                @if ($errors->has('last_name'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('last_name') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group clearValidation">
                                <label for="email">Email <span class="red_lab"> *</span></label>
                                {{ Form::email('email',$data->email,['class' => 'form-control ', 'placeholder' => "Enter email Id",'required'=>'required']) }}
                                @if ($errors->has('email'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('email') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group clearValidation2">
                                <label for="phone">Enter Phone No. <span class="red_lab"> *</span></label>
                                <div>
									 <?php $temp = explode("-", $data->phone_number);
									$temp[0]	=	'+'.$temp[0];
                                    ?>
                                    <div class="col-xs-7 pl-0">
                                        {{ Form::select("contry_code",$phonecode,$temp[0], ['class'=>'form-control']) }}
                                    </div>
                                   
                                    <div class="col-xs-5">
                                        {{ Form::text('phone_number',@$temp[1],['class' => 'form-control clearValidation', 'placeholder' => "Phone Number",'required'=>'required']) }}
                                    </div>
                                </div>
                                @if ($errors->has('phone_number'))
                                <span class="invalid-feedback " role="alert">
                                    <strong>{{ $errors->first('phone_number') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
					@if(auth()->user()->role_id == 2)
						<div class="row">
							<div class="col-md-6">
								<div class="form-group third_party_select">
									<label for="phone">Permissions list <span style="color:#5f8bc2;font-weight:bold;">(Click on module name to select entire module) </span> </label>
									@php $permissions_list = permissions_list();
									@endphp

									{{ Form::select("permissions[]",$permissions_list,$user_permissions,
									['class'=>'form-control','multiple'=>'multiple', 'id'=>'mySelect' ])
								}}
									@if ($errors->has('height'))
									<span class="invalid-feedback " role="alert">
										<strong>{{ $errors->first('height') }}</strong>
									</span>
									@endif
								</div>
							</div>
						</div>
					@endif	
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">

                                <button type="submit" class="btn btn-primary">Submit</button>
                                <a href="{{route('admin.listSubadmin')}}" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>
                            </div>
                        </div>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/css/bootstrap-multiselect.css">
<script type="text/javascript">
    $(document).ready(function() {
   
        $('#mySelect').multiselect({
      includeSelectAllOption: true,
      enableCaseInsensitiveFiltering: true,
      enableClickableOptGroups: true,
     enableCollapsibelOptGroups: true,
     
 
    });

    // $('optgroup').each(function() {
    //   var label = $(this).attr('label');
    //   var checkbox = $('<input type="checkbox" class="selectAll" value="" data-label="' + label + '"> Select All');
    //   $(this).before(checkbox);

    //   checkbox.on('change', function() {
    //     var isChecked = $(this).prop('checked');
    //     $(this).siblings('select').find('option').prop('selected', isChecked).trigger('change');
    //   });
    // });
    // Add "Select All" checkboxes for each optgroup label
  

   
       // $('#mySelect').multiselect();
    });
</script>
<script>
	$(function() {	
			// Form Validation
			$("#subAdminForm").validate({		
				rules:{
					first_name:{
						required: true,
						minlength:2,
						maxlength:30,
						notNumber:true
					},
					last_name:{
						required: true,
						minlength:2,
						maxlength:30,
						notNumber:true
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
				},
				messages: {
					first_name: {minlength:"Please enter first name (minimum 2 characters and maximum 30 characters).",maxlength:"Please enter first name (minimum 2 characters and maximum 30 characters)."},
					last_name: {minlength:"Please enter first name (minimum 2 characters and maximum 30 characters).",maxlength:"Please enter first name (minimum 2 characters and maximum 30 characters)."},
					//email: "Please enter a valid email.",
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
				// Make sure the form is submitted to the destination defined
				// in the "action" attribute of the form when valid
				/*submitHandler: function(form) {
				}*/
				
			});
	});
</script>
@stop


