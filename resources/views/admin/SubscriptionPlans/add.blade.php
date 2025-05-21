@extends('admin.layouts.default_layout')

@section('content')
<div class="header">
    <ol class="breadcrumb">
        <li><a href="{{ url('admin/dashboard') }}">Home</a></li>
        <li><a href="{{ route('SubscriptionPlan.index') }}">Subscription</a></li>
        <li class="active">{{ __('Add') }}</li>
    </ol>
</div>

<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">Add Subscription Plan</h3>
                </div>
                <div class="panel-body">
                    {{ Form::open(['id' => 'subscriptionForm', 'role' => 'form', 'route' => 'admin.SubscriptionPlan.save', 'enctype' => 'multipart/form-data']) }}

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('plan_name') ? 'has-error' : '' }}">
                                <label for="plan_name">Plan Name <span class="text-danger">*</span></label>
                                {{ Form::text('plan_name', old('plan_name'), ['class' => 'form-control', 'maxlength' => 150, 'placeholder' => 'Subscription Name', 'required']) }}
                                @error('plan_name')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('price') ? 'has-error' : '' }}">
                                <label for="price">Amount <span class="text-danger">*</span></label>
                                {{ Form::number('price', old('price'), ['class' => 'form-control', 'maxlength' => 150, 'placeholder' => 'Amount', 'required', 'step' => '0.01', 'min' => 0]) }}
                                @error('price')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('validity') ? 'has-error' : '' }}">
                                <label for="validity">Duration (In Days) <span class="text-danger">*</span></label>
                                {{ Form::number('validity', old('validity'), ['class' => 'form-control', 'maxlength' => 4, 'placeholder' => 'Duration (In Days)', 'required', 'min' => 1]) }}
                                @error('validity')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('description') ? 'has-error' : '' }}">
                                <label for="description">Description <span class="text-danger">*</span></label>
                                {{ Form::text('description', old('description'), ['class' => 'form-control', 'maxlength' => 150, 'placeholder' => 'Description', 'required']) }}
                                @error('description')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('match_profile') ? 'has-error' : '' }}">
                                <label for="match_profile">Match Profile <span class="text-danger">*</span></label>
                                {{ Form::text('match_profile', old('match_profile'), ['class' => 'form-control', 'maxlength' => 150, 'placeholder' => 'Match Profile', 'required']) }}
                                @error('match_profile')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('unmatch_profile') ? 'has-error' : '' }}">
                                <label for="unmatch_profile">Unmatch Profile <span class="text-danger">*</span></label>
                                {{ Form::text('unmatch_profile', old('unmatch_profile'), ['class' => 'form-control', 'maxlength' => 150, 'placeholder' => 'Unmatch Profile', 'required']) }}
                                @error('unmatch_profile')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('remove_profile') ? 'has-error' : '' }}">
                                <label for="remove_profile">Remove Profile <span class="text-danger">*</span></label>
                                {{ Form::text('remove_profile', old('remove_profile'), ['class' => 'form-control', 'maxlength' => 150, 'placeholder' => 'Remove Profile', 'required']) }}
                                @error('remove_profile')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('date_arrange_at_a_time') ? 'has-error' : '' }}">
                                <label for="date_arrange_at_a_time">Dates Arranged at any one time <span class="text-danger">*</span></label>
                                {{ Form::text('date_arrange_at_a_time', old('date_arrange_at_a_time'), ['class' => 'form-control', 'placeholder' => 'Dates Arranged at any one time', 'required']) }}
                                @error('date_arrange_at_a_time')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('reschedule_date') ? 'has-error' : '' }}">
                                <label for="reschedule_date">Reschedule Date <span class="text-danger">*</span></label>
                                {{ Form::text('reschedule_date', old('reschedule_date'), ['class' => 'form-control', 'placeholder' => 'Reschedule Date', 'required']) }}
                                @error('reschedule_date')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('question_card') ? 'has-error' : '' }}">
                                <label for="question_card">Question Cards <span class="text-danger">*</span></label>
                                {{ Form::text('question_card', old('question_card'), ['class' => 'form-control', 'maxlength' => 150, 'placeholder' => 'Question Cards', 'required']) }}
                                @error('question_card')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('change_location') ? 'has-error' : '' }}">
                                <label for="change_location">Change Current Location <span class="text-danger">*</span></label>
                                {{ Form::text('change_location', old('change_location'), ['class' => 'form-control', 'placeholder' => 'Change Current Location', 'required']) }}
                                @error('change_location')
                                    <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">Submit</button>
                            <a href="{{ route('SubscriptionPlan.index') }}" class="btn btn-default ml-2">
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

{{-- Validation Script --}}
<script>
    $(function () {
        $.validator.addMethod("notNumber", function(value, element) {
            return this.optional(element) || isNaN(value);
        }, "Please enter characters only.");

        $.validator.addMethod("onlyInteger", function(value, element) {
            return this.optional(element) || /^[0-9]+$/.test(value);
        }, "Please enter only integers.");

        $("#subscriptionForm").validate({
            rules: {
                plan_name: {
                    required: true,
                    minlength: 2,
                    maxlength: 30,
                    notNumber: true,
                },
                price: {
                    required: true,
                    number: true,
                    range: [0, 100000]
                },
                validity: {
                    required: true,
                    number: true,
                    minlength: 1,
                    maxlength: 4,
                    min: 1,
                    onlyInteger: true
                },
                description: {
                    required: true,
                    minlength: 2,
                    maxlength: 100,
                },
                match_profile: {
                    required: true,
                    minlength: 1,
                    maxlength: 100,
                },
                unmatch_profile: {
                    required: true,
                    minlength: 1,
                    maxlength: 100,
                },
                remove_profile: {
                    required: true,
                    minlength: 1,
                    maxlength: 100,
                },
                question_card: {
                    required: true,
                    minlength: 1,
                    maxlength: 100,
                },
                date_arrange_at_a_time: {
                    required: true,
                },
                reschedule_date: {
                    required: true,
                },
                change_location: {
                    required: true,
                }
            },
            messages: {
                plan_name: {
                    minlength: "Please enter at least 2 characters.",
                    maxlength: "Maximum 30 characters allowed."
                },
                validity: {
                    min: "Please enter a value greater than or equal to 1.",
                    minlength: "Please enter at least 1 digit.",
                    maxlength: "Maximum 4 digits allowed."
                },
                price: {
                    min: "Please enter a value greater than or equal to 0."
                },
                description: {
                    minlength: "Please enter at least 2 characters.",
                    maxlength: "Maximum 100 characters allowed."
                }
            },
            errorClass: "help-block",
            errorElement: "span",
            highlight: function (element) {
                $(element).closest('.form-group').addClass('has-error').removeClass('has-success');
            },
            unhighlight: function (element) {
                $(element).closest('.form-group').removeClass('has-error').addClass('has-success');
            }
        });
    });
</script>
@stop
