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
                                        <input type="number" name="warning_prc" id="warning_prc" class="form-control" placeholder="Enter Profile report count" value="{{ old('warning_prc',$settings['Warning Profile Report Count']) }}">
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
                                        <input type="number" name="block_prc" id="block_prc" class="form-control" placeholder="Enter Profile report count" value="{{ old('block_prc',$settings['Block Profile Report Count']) }}">
                                        @if($errors->has('block_prc'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('block_prc') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- <div class="col-md-12">
                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="free_coins_nu">Free Coins For New User<span class="red_lab"> *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="free_coins_nu" id="free_coins_nu" class="form-control" placeholder="Enter Free Coins For New User" value="{{ old('free_coins_nu',$settings['Free Coins For New User']) }}">
                                        @if ($errors->has('free_coins_nu'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('free_coins_nu') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="free_coins_rf">Free Coins For Refer
                                    Friends<span class="red_lab"> *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="free_coins_rf" id="free_coins_rf" class="form-control" placeholder="Enter Free Coins For Refer Friends" value="{{ old('free_coins_rf',$settings['Free Coins For Refer Friends']) }}">
                                        @if ($errors->has('free_coins_rf'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('free_coins_rf') }}</strong>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div> -->

                        <div class="col-md-12" style="display:none;">
                            <div class="col-md-6">
                                <label class="col-md-6 pad0px" for="photo_min_limit">Minimum Photos to show on profile<span class="red_lab ">
                                        *</span></label>
                                <div class="form-group row">

                                    <div class="col-md-4">
                                        <input type="number" name="photo_min_limit" id="photo_min_limit" class="form-control" placeholder="Enter Minimum Limit" value="{{ old('photo_min_limit',$settings['Photos Min']) }}">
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
                                        <input type="number" name="photo_max_limit" id="photo_max_limit" required="required" class="form-control" placeholder="Enter Maximum Limit" value="{{ old('photo_max_limit',$settings['Photos Max']) }}">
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
                                        <input type="number" name="no_in_u_c_select" id="no_in_u_c_select" class="form-control" placeholder="Number of Interest User Can Select" value="{{ old('no_in_u_c_select',$settings['Number of Interest User Can Select']) }}">
                                        @if ($errors->has('no_in_u_c_select'))
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $errors->first('no_in_u_c_select') }}</strong>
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
                // free_coins_nu: {
                //     required: true,
                //     digits: true,
                //     min: 1,
                //     max: 999
                // },
                // free_coins_rf: {
                //     required: true,
                //     digits: true,
                //     min: 1,
                //     max: 999
                // },
                no_in_u_c_select: {
                    required: true,
                    digits: true,
                    min: 3,
                    max: 9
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
@endsection