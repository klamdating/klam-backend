@extends('admin.layouts.default_layout')
@section('content')
<script type="text/javascript" src="https://cdn.ckeditor.com/4.4.7/full/ckeditor.js"></script>
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Edit CMS </li>
    </ol>
</div>
<section id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Edit CMS</div>
                    </div>
                </div>


                <div class="panel-body">
                    {!! Form::model($result,['role' => 'form','url' => 'admin/cms-manager/edit-cms/'.$result->id,'id'=>'cmsForm']) !!}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group  <?php echo ($errors->first('name')) ? 'has-error' : ''; ?>">
                                <label for="name">Page Name <span class="red_lab">*</span></label>
                                {{ Form::text('name',null,['class' => 'form-control', 'placeholder' => "Page Name",'required' => "required",'readonly'=>true]) }}
                                <div class="error-message help-inline text-danger">
                                    <?php echo $errors->first('name'); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group  <?php echo ($errors->first('title')) ? 'has-error' : ''; ?>">
                                <label for="title">Page title <span class="red_lab">*</span></label>
                                {{ Form::text('title',null,['class' => 'form-control', 'placeholder' => "Page title",'required' => "required"]) }}
                                <div class="error-message help-inline  text-danger">
                                    <?php echo $errors->first('title'); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group  <?php echo ($errors->first('meta_title')) ? 'has-error' : ''; ?>">
                                <label for="meta_title">Meta title <span class="red_lab">*</span></label>
                                {{ Form::text('meta_title',null,['class' => 'form-control', 'placeholder' => "Meta title",'required' => "required"]) }}
                                <div class="error-message help-inline text-danger">
                                    <?php echo $errors->first('meta_title'); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group  <?php echo ($errors->first('meta_description')) ? 'has-error' : ''; ?>">
                                <label for="meta_description">Meta Description <span class="red_lab">*</span></label>
                                {{ Form::text('meta_description',null,['class' => 'form-control', 'placeholder' => "Meta Description",'required' => "required"]) }}
                                <div class="error-message help-inline text-danger">
                                    <?php echo $errors->first('meta_description'); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group  <?php echo ($errors->first('meta_keywords')) ? 'has-error' : ''; ?>">
                                <label for="meta_keywords">Meta Keywords <span class="red_lab">*</span></label>
                                {{ Form::text('meta_keywords',null,['class' => 'form-control', 'placeholder' => "Meta Keywords",'required' => "required"]) }}
                                <div class="error-message help-inline text-danger">
                                    <?php echo $errors->first('meta_keywords'); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-12">
                            <div class="form-group <?php echo ($errors->first('body')) ? 'has-error' : ''; ?>">
                                <label for="body">CMS Body <span class="red_lab"> *</span></label>
                                {{ Form::textarea("body",null, ['class' => 'form-control','id' => 'body','required' => "required"]) }}
                                <!-- @if ($errors->has('body'))
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $errors->first('body') }}</strong>
                                </span>
                                @endif -->
                                <div class="error-message help-inline text-danger">
                                    <?php echo $errors->first('body'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-primary">Submit</button>
                        <a href="{{ Route('Cms.index') }}" class="btn btn-primary">Back</a>
                    </div>
                    {!! Form::close() !!}
                </div>
            </div>
        </div>
    </div>
</section>
<?php $constant = ''; ?>

<script type="text/javascript">
    $(function() {
        // Form Validation
        window.formReference = $("#cmsForm").validate({
            rules: {
                name: {
                    required: true,
                    minlength: 2,
                    maxlength: 30,
                    notNumber: true,

                },
                title: {
                    required: true,
                    minlength: 2,
                    maxlength: 30,
                    notNumber: true,

                },
                meta_title: {
                    required: true,
                    minlength: 2,
                    maxlength: 30,
                    notNumber: true,

                },
                meta_description: {
                    required: true,
                    minlength: 2,
                    maxlength: 30,
                    notNumber: true,

                },
                meta_keywords: {
                    required: true,
                    minlength: 2,
                    maxlength: 30,
                    notNumber: true,

                },
                body: {
                    required: true
                }

            },
            messages: {
                name: {
                    minlength: "Please enter (minimum 2 characters and maximum 30 characters).",
                    maxlength: "Please enter (minimum 2 characters and maximum 30 characters).",

                },
                title: {
                    minlength: "Please enter (minimum 2 characters and maximum 30 characters).",
                    maxlength: "Please enter (minimum 2 characters and maximum 30 characters).",

                },
                meta_title: {
                    minlength: "Please enter (minimum 2 characters and maximum 30 characters).",
                    maxlength: "Please enter (minimum 2 characters and maximum 30 characters).",

                },
                meta_description: {
                    minlength: "Please enter (minimum 2 characters and maximum 30 characters).",
                    maxlength: "Please enter (minimum 2 characters and maximum 30 characters).",

                },
                meta_keywords: {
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
</script>
@endsection