@extends('admin.layouts.default_layout')
@section('content')




<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
        <li><a href="{{route('admin.listAnswer')}}">Answer</a></li>
        <li class="active">{{ trans("Edit") }}</li>
    </ol>


</div>


<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Edit Answer</div>
                    </div>
                </div>
                <div class="panel-body">
                    {{ Form::model($data,['role' =>'form','url'=>'admin/answer-list/update/'.$data->id,'enctype' => 'multipart/form-data', 'id'=>'EditAnswerForm']) }}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="question_text">Question<span class="red_lab"> *</span></label>
                                <select name="vibe_question_id" class="form-control">
                                    <option value="">Select Question</option>
                                    @foreach ($questions as $question)
                                    <option value="{{$question->id}}" {{ old('vibe_question_id', $data->vibe_question_id ?? '') == $question->id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($question->question_text ?? '', 50, '...') }}</option>
                                    @endforeach
                                </select>
                                @if ($errors->has('vibe_question_id'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('vibe_question_id') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="first_name">Answer <span class="red_lab"> *</span></label>
                                {{ Form::text('answer_text',old('answer_text', $data->answer_text),['class' => 'form-control', 'placeholder' => "Answer",'required'=>'required']) }}
                                @if ($errors->has('answer_text'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('answer_text') }}</strong>
                                </span>
                                @endif
                            </div>
                        </div>

                    </div>


                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">

                                <button type="submit" class="btn btn-primary">Submit</button>
                                <a href="{{route('admin.listAnswer')}}" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>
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
        $("#EditAnswerForm").validate({
            rules: {
                answer_text: {
                    required: true,
                    minlength: 2,
                    maxlength: 250,

                },
                vibe_question_id: {
                    required: true,
                },

            },
            messages: {
                vibe_question_id: {
                    required: "Question is required",

                },
                answer_text: {
                    required: "Answer is required",
                    minlength: "Please enter answer (minimum 2 characters and maximum 250 characters).",
                    maxlength: "Please enter answer (minimum 2 characters and maximum 250 characters)."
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