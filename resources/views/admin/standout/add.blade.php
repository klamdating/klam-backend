@extends('admin.layouts.default_layout')
@section('content')

<div class="header">
    <ol class="breadcrumb">
        <li><a href="{{ url('admin/dashboard') }}">Home</a></li>
        <li><a href="{{ route('admin.Standoutlist') }}">Standout Feature</a></li>
        <li class="active">{{ __('Add') }}</li>
    </ol>
</div>

<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Add Standout Feature</div>
                    </div>
                </div>

              <div class="panel-body">
                    {{ Form::open([
                        'route' => 'admin.standout.save',
                        'enctype' => 'multipart/form-data',
                        'id' => 'standoutForm'
                    ]) }}

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group clearValidation @error('name') has-error @enderror">
                                <label for="name">Name <span class="text-danger">*</span></label>
                                {{ Form::text('name', null, [
                                    'class' => 'form-control',
                                    'maxlength' => 150,
                                    'placeholder' => 'Name',
                                    'required'
                                ]) }}
                                @error('name')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group upload_img @error('flag') has-error @enderror">
                                <label for="imageInput">Image <span class="text-danger">*</span></label>
                                <input
                                    type="file"
                                    name="flag"
                                    id="imageInput"
                                    accept="image/*"
                                    required
                                    data-preview="#image-preview"
                                >
                                <span id="file-size-error" class="text-danger"></span>
                                @error('flag')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                                <span class="text-danger d-block">Note: Best image size 100x60</span>
                            </div>
                        </div>
                        <div class="col-sm-2">
                            <img id="image-preview"
                                class="img-fluid rounded"
                                width="150px"
                                alt="Imae Preview"
                                style="display: none;"
                            />
                        </div>
                    </div>
                </div>


                    <div class="row">
                        <div class="col-md-12 mt-3">
                            <button type="submit" class="btn btn-primary">Submit</button>
                            <a href="{{ route('admin.Standoutlist') }}" class="btn btn-default">
                                <i class="icon-refresh"></i> {{ __('Cancel') }}
                            </a>
                        </div>
                    </div>

                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(function () {
        const form = $("#standoutForm");

        form.validate({
            rules: {
                name: {
                    required: true,
                    minlength: 2,
                    maxlength: 30,
                    notNumber: true
                },
                flag: {
                    extension: "jpeg|png|jpg|gif|JPEG|PNG|JPG|GIF",
                    filesize: 1 // in MB
                }
            },
            messages: {
                name: {
                    minlength: "Please enter name (minimum 2 characters and maximum 30 characters).",
                    maxlength: "Please enter name (minimum 2 characters and maximum 30 characters)."
                }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function (element) {
                $(element).closest('.form-group').addClass('error');
            },
            unhighlight: function (element) {
                $(element).closest('.form-group').removeClass('error').addClass('success');
            }
        });

        $('#imageInput').on('change', function () {
            const input = this;
            const preview = $('#image-preview');

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.attr('src', e.target.result).show();
                }
                reader.readAsDataURL(input.files[0]);
            }
        });
    });
</script>
@endpush

@stop
