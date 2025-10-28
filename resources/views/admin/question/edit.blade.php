@extends('admin.layouts.default_layout')
@section('content')




<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
        <li><a href="{{route('admin.listQuestion')}}">Question</a></li>
        <li class="active">{{ trans("Edit") }}</li>
    </ol>


</div>


<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Edit Question</div>
                    </div>
                </div>
                <div class="panel-body">
                    {{ Form::model($data,['role' =>'form','url'=>'admin/question-list/update/'.$data->id,'enctype' => 'multipart/form-data', 'id'=>'EditQuestionForm']) }}

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="first_name">Question <span class="red_lab"> *</span></label>
                                {{ Form::text('question_text',$data->question_text,['class' => 'form-control', 'placeholder' => "Question",'required'=>'required']) }}
                                @if ($errors->has('question_text'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('question_text') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
                        
                    </div>
                    
					
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">

                                <button type="submit" class="btn btn-primary">Submit</button>
                                <a href="{{route('admin.listQuestion')}}" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>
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
        $("#EditQuestionForm").validate({
            rules: {
                question_text: {
                    required: true,
                    minlength: 2,
                    maxlength: 250,
                    
                },
               
            },
            messages: {
                question_text: {
                    required: "Question is required",
                    minlength: "Please enter question (minimum 2 characters and maximum 250 characters).",
                    maxlength: "Please enter question (minimum 2 characters and maximum 250 characters)."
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
</script>
@stop


