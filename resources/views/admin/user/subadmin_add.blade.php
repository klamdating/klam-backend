@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">
       
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
        <li><a href="{{route('admin.listSubadmin')}}">Sub-Admin</a></li>
        <li class="active">{{ trans("Add") }}</li>
    </ol>


</div>
<div id="page-inner">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Add Sub-Admin</div>
                    </div>
                </div>
                <div class="panel-body">
                    {{ Form::open(['role' =>'form','route'=>'admin.saveSubadmin','enctype' => 'multipart/form-data', 'id'=>'subAdminForm']) }}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="first_name">First Name <span class="red_lab"> *</span></label>
                                {{ Form::text('first_name','',['class' => 'form-control', 'placeholder' => "First Name",'required'=>'required']) }}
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
                                {{ Form::text('last_name','',['class' => 'form-control', 'placeholder' => "Last Name",'required'=>'required']) }}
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
                                {{ Form::email('email','',['class' => 'form-control ', 'placeholder' => "Enter email Id",'required'=>'required']) }}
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
                                    <div class="col-xs-7 pl-0">
                                        {{ Form::select("contry_code",$phonecode,'', ['class'=>'form-control']) }}
                                    </div>
                                    <div class="col-xs-5">
                                        {{ Form::text('phone_number','',['class' => 'form-control ', 'placeholder' => "Phone Number",'required'=>'required']) }}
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
                    @php
                    $isPasswordVisible = false;
                    $isConfirmPasswordVisible = false;
                    @endphp
                    <div class="row">
                        <div class="col-sm-6">
						 <div class="form-group">
                            <label for="password">Password<span class="red_lab"> *</span></label>
                            <input class="form-control" id="password" placeholder="Enter Password" reqired="required" name="password" type="password" value="{{ old('password')}}">

                            @if ($errors->has('password'))
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $errors->first('password') }}</strong>
                            </span>
                            @endif
                            <i class="fa fa-eye form-control-feedback cp eye-icon-fa" id="togglePassword"></i>
							</div>
                        </div>


                        <div class="col-sm-6">
							<div class="form-group">
                            <label for="confirm_password">Confirm Password<span class="red_lab"> *</span></label>
                            <input class="form-control" id="confirm_password" placeholder="Enter Confirm Password" reqired="required" name="confirm_password" type="password" value="{{ old('confirm_password')}}">
                            @if ($errors->has('confirm_password'))
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $errors->first('confirm_password') }}</strong>
                            </span>
                            @endif
                            <i class="fa fa-eye form-control-feedback cp eye-icon-fa" id="togglePassword2"></i>
							</div>
                        </div>

                    </div>
                    </br>
					@if(auth()->user()->role_id == 2)
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group third_party_select">
                                <label for="phone">Permissions list <span style="color:#5f8bc2;font-weight:bold;">(Click on module name to select entire module) </span></label>
                                <!--<select id="mySelect" multiple="multiple" class="form-control">
                                 <optgroup label="Lime No. 2" value="b3a2eff6-5351-4b0f-9861-0d47e136517d">
                                    <option value="90b4365b-9ddc-4c08-9e42-03662d73d923" label="Chimneys and Towers"></option>
                                    <option value="6a7d30d8-e500-476f-a2c6-7adfb47a3e00" label="Height Safety"></option>
                                    <option value="eb89ab4a-0431-4ed2-b6ba-a0c1bc91b0f0" label="Lightning Protection"></option>
                                </optgroup>
                                <optgroup label="Lime No. 4" value="42da4f3e-1944-4f42-a5b7-350871cbffea">
                                    <option value="90b4365b-9ddc-4c08-9e42-03662d73d922" label="Chimneys and Towers4"></option>
                                    <option value="6a7d30d8-e500-476f-a2c6-7adfb47a3e03" label="Height Safety4"></option>
                                    <option value="eb89ab4a-0431-4ed2-b6ba-a0c1bc91b0f3" label="Lightning Protection4"></option>
                                </optgroup>
                                <optgroup label="Lime No. 1" value="46ec4dec-e669-4829-b99a-5ac64340eb84">
                                    <option value="90b4365b-9ddc-4c08-9e42-03662d73d9231" label="Chimneys and Towers1"></option>
                                    <option value="6a7d30d8-e500-476f-a2c6-7adfb47a3e001" label="Height Safety1"></option>
                                    <option value="eb89ab4a-0431-4ed2-b6ba-a0c1bc91b0f01" label="Lightning Protection1"></option>
                                </optgroup>
                            </select> -->
                                @php $permissions_list = permissions_list(); @endphp

                                {{ Form::select("permissions[]",$permissions_list,'',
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
					password: {
						required: true,
						rule_password: true,
						maxlength: 30
					},
					confirm_password: {
						required: true,
						rule_password: true,
						maxlength: 30,
						equalTo : "#password",
					},
					'permissions[]':{
						required:true,
						}
				},
				messages: {
					first_name: {minlength:"Please enter first name (minimum 2 characters and maximum 30 characters).",maxlength:"Please enter first name (minimum 2 characters and maximum 30 characters)."},
					last_name: {minlength:"Please enter first name (minimum 2 characters and maximum 30 characters).",maxlength:"Please enter first name (minimum 2 characters and maximum 30 characters)."},
					//email: "Please enter a valid email.",
					phone_number:{minlength: "Please enter phone number (minimum 6 digits and maximum 12 digits).",maxlength: "Please enter phone number (minimum 6 digits and maximum 12 digits)."},
					'confirm_password':  {
							equalTo: "Password and confirm password doesn't matched.",
						},
					'permissions[]': "Please select at least 1 permissions",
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

        var isPasswordVisible = false;
        var isConfirmPasswordVisible = false;

        document.getElementById("togglePassword").addEventListener("click", function() {
            var passwordInput = document.getElementById("password");
            isPasswordVisible = !isPasswordVisible; // Toggle the visibility state
            if (isPasswordVisible) {
                passwordInput.setAttribute("type", "text");
                document.getElementById("togglePassword").classList.remove("fa-eye");
                document.getElementById("togglePassword").classList.add("fa-eye-slash");
            } else {
                passwordInput.setAttribute("type", "password");
                document.getElementById("togglePassword").classList.remove("fa-eye-slash");
                document.getElementById("togglePassword").classList.add("fa-eye");
            }
        });

        document.getElementById("togglePassword2").addEventListener("click", function() {
            var confirm_passwordInput = document.getElementById("confirm_password");
            isConfirmPasswordVisible = !isConfirmPasswordVisible; // Toggle the visibility state
            if (isConfirmPasswordVisible) {
                confirm_passwordInput.setAttribute("type", "text");
                document.getElementById("togglePassword2").classList.remove("fa-eye");
                document.getElementById("togglePassword2").classList.add("fa-eye-slash");
            } else {
                confirm_passwordInput.setAttribute("type", "password");
                document.getElementById("togglePassword2").classList.remove("fa-eye-slash");
                document.getElementById("togglePassword2").classList.add("fa-eye");
            }
        });
    });
</script>

@stop
