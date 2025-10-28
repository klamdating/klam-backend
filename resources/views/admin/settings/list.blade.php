@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

    </h1>
    <ol class="breadcrumb">
        <li><a href="{{URL::to('admin/dashboard')}}">Dashboard</a></li>
        <li class="active">Settings</li>
    </ol>
</div>
<div id="page-inner">
    <div class="row">
        <div class="col-md-12">
            <!--   Kitchen Sink -->
            <div class="panel panel-default">

                <div class="panel-body">
                    <div class="table-responsive">
                        {{ Form::open(['role' => 'form', 'route' => 'Settings.save', 'id'=>'settingForm']) }}
                        @csrf
                        <div class="col-md-12">
                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="warning_prc">Warning Profile Report Count
                                    <span class="red_lab"> *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="warning_prc" id="warning_prc" class="form-control" placeholder="Enter Profile report count" value="{{ old('warning_prc',$settings['Warning Profile Report Count']) }}" min="0">
                                        @if($errors->has('warning_prc'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('warning_prc') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="block_prc">Block Profile Report Count <span class="red_lab">
                                        *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="block_prc" id="block_prc" class="form-control" placeholder="Enter Profile report count" value="{{ old('block_prc',$settings['Block Profile Report Count']) }}" min="0">
                                        @if($errors->has('block_prc'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('block_prc') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="minimum_match_required">Minimum Match Required<span class="red_lab"> *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="minimum_match_required" id="minimum_match_required" class="form-control" placeholder="Enter Minimum Match Required" value="{{ old('minimum_match_required',$settings['minimum_match_required']) }}" min="0">
                                        @if ($errors->has('minimum_match_required'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('minimum_match_required') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="minimum_virtual_date_required">Minimum  Date Required<span class="red_lab"> *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="minimum_virtual_date_required" id="minimum_virtual_date_required" class="form-control" placeholder="Enter Minimum Virtual Date Required" value="{{ old('minimum_virtual_date_required',$settings['minimum_virtual_date_required']) }}" min="0">
                                        @if ($errors->has('minimum_virtual_date_required'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('minimum_virtual_date_required') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                          <div class="col-md-12">
                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="minimum_payment_amount">Minimum Payment Amount<span class="red_lab"> *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="minimum_payment_amount" id="minimum_payment_amount" class="form-control" placeholder="Enter Minimum Payment Amount" value="{{ old('minimum_payment_amount',$settings['minimum_payment_amount']) }}" min="0">
                                        @if ($errors->has('minimum_payment_amount'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('minimum_payment_amount') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="maximum_payment_amount">Maximum Payment Amount<span class="red_lab"> *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="maximum_payment_amount" id="maximum_payment_amount" class="form-control" placeholder="Enter Maximum Payment Amount" value="{{ old('maximum_payment_amount',$settings['maximum_payment_amount']) }}" min="0">
                                        @if ($errors->has('maximum_payment_amount'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('maximum_payment_amount') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12" style="display:none;">
                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="photo_min_limit">Minimum Photos to show on profile<span class="red_lab ">
                                        *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="photo_min_limit" id="photo_min_limit" class="form-control" placeholder="Enter Minimum Limit" value="{{ old('photo_min_limit',$settings['Photos Min']) }}" min="0">
                                        @if ($errors->has('photo_min_limit'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('photo_min_limit') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="photo_max_limit">Maximum Photos to show on profile<span class="red_lab">
                                        *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="photo_max_limit" id="photo_max_limit" required="required" class="form-control" placeholder="Enter Maximum Limit" value="{{ old('photo_max_limit',$settings['Photos Max']) }}" min="0">
                                        @if ($errors->has('photo_max_limit'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('photo_max_limit') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="no_in_u_c_select">Maximum of Interest User Can Select
                                    <span class="red_lab"> *</span></label>
                                <div class="form-group row clearValidation">
                                    <div class="col-md-4">
                                        <input type="number" name="no_in_u_c_select" id="no_in_u_c_select" class="form-control" placeholder="Number of Interest User Can Select" value="{{ old('no_in_u_c_select',$settings['Number of Interest User Can Select']) }}" min="0">
                                        @if ($errors->has('no_in_u_c_select'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('no_in_u_c_select') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                                <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="no_in_u_c_select">Invitation time
                                    <span class="red_lab"> *</span></label>
                                <div class="form-group row clearValidation">
                                    <div class="col-md-4">
                                        <input type="number" name="invitationTiming" min="0" max="10" id="invitationTiming" class="form-control" placeholder="Invitation time" value="{{ old('invitationTiming',$settings['invitationTiming']) }}">
                                        @if ($errors->has('invitationTiming'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('invitationTiming') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        

                        <div class="col-md-12">
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Submit</button>
                                <?php /*<a href="{{ route('admin.dashboard') }}" class="btn btn-default"><i
                                            class="icon-refresh"></i> {{ trans('Cancel') }}</a>*/ ?>
                            </div>
                        </div>

                        {{ Form::close() }}
                    </div>
                </div>
            </div>
            <!-- End  Kitchen Sink -->
        </div>
    </div>
</div>

<script>
    $(function() {
        // Custom validator for comparing min and max
        $.validator.addMethod("lessThanEqual", function(value, element, param) {
            let target = $(param);
            if (this.settings.onfocusout) {
                target.off(".validate-lessThanEqual")
                      .on("blur.validate-lessThanEqual", function() {
                          $(element).valid();
                      });
            }
            return Number(value) <= Number(target.val());
        }, "Minimum payment amount cannot be greater than maximum payment amount");

        window.formReference = $("#settingForm").validate({
            rules: {
                warning_prc: {
                    required: true,
                    digits: true,
                    min: 1,
                    max: 999
                },
                block_prc: {
                    required: true,
                    digits: true,
                    min: 1,
                    max: 999
                },
                no_in_u_c_select: {
                    required: true,
                    digits: true,
                    min: 3,
                    max: 9
                },
                minimum_payment_amount: {
                    required: true,
                    digits: true,
                    min: 1,
                    max: 999,
                    lessThanEqual: "#maximum_payment_amount" // custom validation
                },
                maximum_payment_amount: {
                    required: true,
                    digits: true,
                    min: 1,
                    max: 999
                }
            },
            messages: {
                minimum_payment_amount: {
                    lessThanEqual: "Minimum payment amount cannot be greater than maximum payment amount"
                }
            },
            errorClass: "help-inline",
            errorElement: "span",
            highlight: function(element, errorClass, validClass) {
                $(element).parents('.form-group').addClass('error');
            },
            unhighlight: function(element, errorClass, validClass) {
                $(element).parents('.form-group').removeClass('error');
                $(element).parents('.form-group').addClass('success');
            },
        });
    });
</script>

@endsection