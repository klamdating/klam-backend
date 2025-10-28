@extends('admin.layouts.default_layout')
@section('content')
<style>
    #Particular_User {
        display: none;
    }

    .emoji-picker-icon {

        top: 28px !important;
        right: 17px !important;

    }
</style>
<script>
    $(function() {
        // Initializes and creates emoji set from sprite sheet
        window.emojiPicker = new EmojiPicker({
            emojiable_selector: '[data-emojiable=true]',
            assetsPath: "{{ asset('public/lib/img/') }}",
            popupButtonClasses: 'fa fa-smile-o'
        });
        // Finds all elements with `emojiable_selector` and converts them to rich emoji input fields
        // You may want to delay this step if you have dynamically created input fields that appear later in the loading process
        // It can be called as many times as necessary; previously converted input fields will not be converted again
        window.emojiPicker.discover();
    });
</script>
<script src="{{ asset('public/js_emoji/config.min.js') }}"></script>
<script src="{{ asset('public/js_emoji/util.min.js') }}"></script>
<script src="{{ asset('public/js_emoji/jquery.emojiarea.min.js') }}"></script>
<script src="{{ asset('public/js_emoji/emoji-picker.min.js') }}"></script>
<link href="{{ asset('public/lib/css/emoji.css') }}" rel="stylesheet">

<div class="header">
    <h1 class="page-header">
        <!-- <small>Welcome John Doe</small> -->
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
        <li class="active">{{ trans("Send Notification") }}</li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Send Notification</div>
                    </div>
                </div>
                <div class="panel-body">
                    {{ Form::open(['role' =>'form','route'=>'admin.SendNotification','id'=>'pushNotifyForm']) }}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group  <?php echo ($errors->first('title')) ? 'has-error' : ''; ?>">
                                <label for="title">Notification Title <span class="red_lab">*</span></label>
                                {{ Form::text('title',null,['class' => 'form-control', 'placeholder' => "Notification Title",'required'=>'required']) }}
                                <div class="error-message help-inline">
                                    <?php echo $errors->first('title'); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group  <?php echo ($errors->first('user_type')) ? 'has-error' : ''; ?>">
                                <label for="user_type">User Type <span class="red_lab">*</span></label>
                                {{ Form::select("user_type",[null=>trans("Please select User Type") ] + $userType,'', ['class'=>'form-control','id'=>'user_type','required'=>'required']) }}
                                <div class="error-message help-inline">
                                    <?php echo $errors->first('user_type'); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6"></div>
                    </div>

                    <div class="row" id="Particular_User">
                        <div class="col-md-6">
                            <div class="form-group   <?php echo ($errors->first('user_id')) ? 'has-error' : ''; ?>">
                                <label for="user_id">Select Particular User <span class="red_lab">*</span></label>
                                @php $userList = user_list();
                                @endphp
                                {{ Form::select("user_id",[null=>trans("Select Particular User") ] + $userList,'', ['class'=>'form-control','style'=>'width:300px;','id'=>'mySelect']) }}
                                <div class="error-message help-inline">
                                    <?php echo $errors->first('user_id'); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6"></div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group  <?php echo ($errors->first('description')) ? 'has-error' : ''; ?>">
                                <label for="description" class='description_data'>Description <span class="red_lab">*</span></label>
                                {{ Form::textarea("description", null, ['class'=>'form-control text_area','data-emojiable'=>'true', 'rows' => 4, 'cols' => 54,'maxlength'=>'500']) }}
                                <div class="error-message help-inline">
                                    <?php echo $errors->first('description'); ?>
                                </div>
                                <div class="error help-inline desc_error">
                                    <?php echo $errors->first('description'); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6"></div>
                    </div>

                    <!-- <div class="form-group">
                        <div class="col-sm-8">
                            <label for="exampleInputEmail1">Email Body<span class="red_lab"> *</span></label>
                            {{ Form::textarea("email_body",null, ['class' => 'form-control','id' => 'body']) }}
                            @if ($errors->has('email_body'))
                                <span class="invalid-feedback" role="alert" >
                                    <strong>{{ $errors->first('email_body') }}</strong>
                                </span>
                            @endif
                        </div>
                    </div> -->

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Submit</button>
                                <?php /*<a href="{{route('admin.dashboard')}}" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>*/ ?>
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
    $(document).ready(function() {
        $('#pushNotifyForm').submit(function(event) {

            var textLength = $('.text_area').val().length;


            // Define the minimum allowed length
            var minLength = 2;
            var maxLength = 500;

        // Check if the length is within the allowed range

        if (textLength<1){
            //#e3342f
            $('.desc_error').show();
            $('.description_data').addClass('error');
            $('.desc_error').text('This field is required.');
            event.preventDefault();
        } else if (textLength < minLength) {

            // Display an error message
            $('.desc_error').show();
            $('.description_data').addClass('error');
            $('.desc_error').text('Please enter at least ' + minLength + ' characters.');

                // Prevent the form from submitting
                event.preventDefault();
            } else if (textLength > maxLength) {
                $('.desc_error').show();
                $('.desc_error').text('Cannot exceed ' + maxLength + ' characters.');
                event.preventDefault();
            } else {
                $('.desc_error').hide();
                $('.description_data').removeClass('error');
                // Clear the error message if the length is within the allowed range
                $('.desc_error').text('');
            }

        });



    });

    $(function() {
        window.formReference = $("#pushNotifyForm").validate({
            rules: {
                title: {
                    required: true,
                    minlength: 2,
                    maxlength: 100
                },
                user_id: {
                    required: true,
                },
                user_type: {
                    required: true,
                },

            },
            messages: {},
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

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        $('#mySelect').select2();
        /*  CKEDITOR.replace('body', {
             allowedContent: true,
             height: 320,
             removeButtons: 'Cut,Copy,Paste,Undo,Redo,Link,Unlink,Image,Table,HorizontalRule,SpecialChar,Maximize,Source',

         }); */
    });
</script>
<?php if (isset($selected_user_type) && $selected_user_type > 0) { ?>
    <script>
        var selected_user_type = '<?php echo $selected_user_type; ?>';
        var selected_user_id = '<?php echo $selected_user_id; ?>';
        $(document).ready(function() {
            $('#user_type').val(selected_user_type);
            $('#mySelect').val(selected_user_id);
            selectUserType();
        });
    </script>
<?php } ?>
<script>
    $(document).ready(function() {
        $('#user_type').change(function() {
            selectUserType();
        });
    });

    function selectUserType() {
        if ($('#user_type').val() == '2') {
            $('#Particular_User').show();
        } else {
            $('#Particular_User').hide();
        }
    }
</script>
@stop
