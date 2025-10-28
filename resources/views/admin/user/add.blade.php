@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
            <h1 class="page-header">
                Add User
                <!-- <small>Welcome John Doe</small> -->
            </h1>
            <ol class="breadcrumb">
	          <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
	          <li><a href="{{route('admin.listUsers')}}">Users</a></li>
	          <li class="active">{{ trans("Add") }}</li>
	        </ol>


</div>
<div id="page-inner">


<div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Add User</div>
                    </div>
                </div>
                <div class="panel-body">
	{{ Form::open(['role' =>'form','route'=>'admin.saveUser','enctype' => 'multipart/form-data']) }}
				<div class="row">
                    <div class="col-md-6">
						<div class="form-group">
                            <label for="full_name">Name <span class="red_lab"> *</span></label>
                            {{ Form::text('full_name','',['class' => 'form-control', 'placeholder' => "Name"]) }}
							@if ($errors->has('full_name'))
								<span class="invalid-feedback" role="alert" >
									<strong>{{ $errors->first('full_name') }}</strong>
								</span>
							@endif
                        </div>
                    </div>
                    <div class="col-md-6">
						<div class="form-group">
                            <label for="phone">Phone Number <span class="red_lab"> *</span></label>
                            <div>
	                            <div class="col-xs-3 pl-0">
		                            {{ Form::select("contry_code",$phonecode,'', ['class'=>'form-control']) }}
		                        </div>
	                            <div class="col-xs-9">
		                            {{ Form::text('phone_number','',['class' => 'form-control', 'placeholder' => "Phone Number"]) }}
		                        </div>
		                    </div>
							@if ($errors->has('phone_number'))
								<span class="invalid-feedback " role="alert" >
									<strong>{{ $errors->first('phone_number') }}</strong>
								</span>
							@endif
                        </div>
                    </div>
                </div>

				<div class="row">
                    <div class="col-md-6">
						<div class="form-group  <?php echo ($errors->first('dob')) ? 'has-error' : ''; ?>">
                            <label for="dob">Body Types</label>
                            {{ Form::select("body_types",[null=>trans("Please select body type")]+ $body_types,'', ['class'=>'form-control']) }}
							<div class="error-message help-inline">
								<?php echo $errors->first('dob'); ?>
							</div>
                        </div>
                    </div>

                    <div class="col-md-6">
						<div class="form-group  <?php echo ($errors->first('gender')) ? 'has-error' : ''; ?>">
                            <div><label for="gender">Gender</label></div>
								<div class="radio3 radio-check radio-inline">
                                  {{ Form::radio('gender','1',true,array('id'=>'male_id')) }}
                                  <label for="male_id">
                                    Male
                                  </label>
                                </div>
                                <div class="radio3 radio-check radio-inline">
                                  {{ Form::radio('gender','2',false,array('id'=>'female_id')) }}
                                  <label for="female_id">
                                    Female
                                  </label>
                                </div>
							<div class="error-message help-inline">
								<?php echo $errors->first('gender'); ?>
							</div>
                        </div>
                    </div>
                </div>

                <div class="row">
                	<div class="col-md-6">
						<div class="form-group  <?php echo ($errors->first('religions')) ? 'has-error' : ''; ?>">
                            <label for="religions">Religions</label>
                            {{ Form::select("religions",[null=>trans("Please select religion") ] + $religions,'', ['class'=>'form-control']) }}
							<div class="error-message help-inline">
								<?php echo $errors->first('religions'); ?>
							</div>
                        </div>
                    </div>

                    <div class="col-md-6">
						<div class="form-group  <?php echo ($errors->first('looking_for')) ? 'has-error' : ''; ?>">
                            <label for="looking_for">Looking For</label>
                            {{ Form::select("looking_for",[null=>'Please select '] +$looking_for,'', ['class'=>'form-control']) }}
							<div class="error-message help-inline">
								<?php echo $errors->first('looking_for'); ?>
							</div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="phone">Height <span class="red_lab"> *</span></label>
                            <div class="clearfix">
                                <?php $height_type = array('Feet'=>'Feet','Cm'=>'Cm'); ?>
                                <div class="col-xs-3 pl-0">
                                    {{ Form::select("height_type",$height_type,'', ['class'=>'form-control']) }}
                                </div>
                                <div class="col-xs-9">
                                    {{ Form::text('height','',['class' => 'form-control', 'placeholder' => "Height"]) }}
                                </div>
                            </div>
                            @if ($errors->has('height'))
                                <span class="invalid-feedback " role="alert" >
                                    <strong>{{ $errors->first('height') }}</strong>
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group  <?php echo ($errors->first('image')) ? 'has-error' : ''; ?>">
                            <label for="exampleInputEmail1">Image</label>
                                <input data-preview="#preview" name="image" type="file" id="imageInput" accept="image/*">
                                @if ($errors->has('image'))
                                    <span class="invalid-feedback error" role="alert" >
                                        <strong>{{ $errors->first('image') }}</strong>
                                    </span>
                                @endif
                        </div>
                    </div>
                </div>


				<div class="row">
					<div class="col-md-12">
						<div class="form-group">

	                        <button type="submit" class="btn btn-primary">Submit</button>
	                        <a href="" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>
	                    </div>
	                </div>
	            </div>
                {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
</div>
@stop
