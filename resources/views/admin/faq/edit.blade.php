@extends('admin.layouts.default_layout')

@section('content')
<script src="https://cdn.ckeditor.com/4.4.7/full/ckeditor.js"></script>
<style>
    span#question-error, span#category-error, span#answer-error {
        color: red;
    }

    .error-message {
        color: red; /* Style for error messages */
    }
</style>
<div class="header">
    <h1 class="page-header"></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li><a href="{{ route('admin.faq.index') }}">FAQ/Privacy Policy</a></li>
        <li class="active">Edit FAQ/Privacy Policy</li>
    </ol>
</div>

<section id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Edit FAQ/Privacy Policy</div>
                    </div>
                </div>

                <div class="panel-body">
                    {{ Form::model($faq, ['route' => ['admin.faq.update', $faq->id], 'method' => 'POST', 'enctype' => 'multipart/form-data', 'id' => 'EditFaqForm']) }}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="question">Question <span class="red_lab">*</span></label>
                                {{ Form::text('question', null, [
                                    'class' => 'form-control',
                                    'placeholder' => 'Question',
                                    'required' => 'required',
                                ]) }}
                                <div class="error-message help-inline">
                                    {{ $errors->first('question') }}
                                </div>
                            </div>
                        </div>
                    
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="category">Category <span class="red_lab">*</span></label>
                                {{ Form::select('category', $faqCategories, $faq->category, [
                                    'class' => 'form-control',
                                    'placeholder' => 'Select Category',
                                    'required' => 'required',
                                ]) }}
                                <div class="error-message help-inline">
                                    {{ $errors->first('category') }}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label for="answer">Answer <span class="red_lab">*</span></label>
                                {{ Form::textarea('answer', null, [
                                    'class' => 'form-control',
                                    'id' => 'answer',
                                    'required' => 'required',
                                ]) }}
                                <div id="answer-error" class="text-danger"></div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-primary">Update</button>
                        <a href="{{ route('admin.faq.index') }}" class="btn btn-primary">Back</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
</section>

<script type="text/javascript">
    $(function() {
        CKEDITOR.replace('answer', {
            allowedContent: true,
            height: 320
        });

        $('#EditFaqForm').validate({
            ignore: [],
            rules: {
                question: {
                    required: true,
                    minlength: 2,
                    maxlength: 250,
                },
                category: {
                    required: true
                },
                answer: {
                    required: function() {
                        CKEDITOR.instances.answer.updateElement();
                        return $('#answer').val().length === 0;
                    }
                }
            },
            messages: {
                question: {
                    required: "Please enter a question.",
                    minlength: "Please enter at least 2 characters.",
                    maxlength: "Please enter no more than 250 characters.",
                },
                category: {
                    required: "Please select a category."
                },
                answer: {
                    required: "Please provide an answer."
                }
            },
            errorPlacement: function(error, element) {
                if (element.attr("name") == "answer") {
                    error.appendTo("#answer-error");
                } else {
                    error.insertAfter(element);
                }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function(element, errorClass, validClass) {
                $(element).closest('.form-group').addClass('has-error');
            },
            unhighlight: function(element, errorClass, validClass) {
                $(element).closest('.form-group').removeClass('has-error');
                $(element).closest('.form-group').addClass('has-success');
            },
        });
    });
</script>

@endsection
