@extends('admin.layouts.default_layout')
@section('content')
<script type="text/javascript" src="https://cdn.ckeditor.com/4.4.7/full/ckeditor.js"></script>
<div class="header"> 
            <h1 class="page-header">
                <!-- <small>Welcome John Doe</small> -->
            </h1>
            <ol class="breadcrumb">
	          <li><a href="{{URL::to('admin/dashboard')}}">Home</a></li>
	           <li><a href="{{route('admin.Supportlist')}}">Support</a></li>
	          <li class="active">{{ trans("Reply") }}</li>
	        </ol> 
       

</div>
<div id="page-inner">


<div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="card-title">
                        <div class="title">Reply #{{$data->id}}</div>
                    </div>
                </div>
                <div class="panel-body">
				
				
				{{$data->decription}}	
					
				<br/>	<br/>
				{{--	
				@if(!$data->comments->isEmpty())
                     @foreach($data->comments as $key => $record)
					<div class="well well-lg">{{ $record->description }} <b>{{ date('Y-m-d h:i:s A',strtotime($record->created_at)) }}</b> </div>
					@endforeach
				@endif
				--}}
				<br/>	<br/>
				
	           {{ Form::open(['role' =>'form','url'=>'admin/support-list/update/'.$data->id,'enctype' => 'multipart/form-data']) }}
    				<div class="row">
                        <div class="col-md-6">
    						<div class="form-group">
                                <label for="message">Message <span class="red_lab"> *</span></label>
                                {{ Form::textarea('message',$data->message,['class' => 'form-control', 'placeholder' => "Message"]) }}
    							@if ($errors->has('message'))
    								<span class="invalid-feedback" role="alert" >
    									<strong>{{ $errors->first('message') }}</strong>
    								</span>
    							@endif
                            </div>
                        </div>                        
                    </div>

					

    				<div class="row">
    					<div class="col-md-12">
    						<div class="form-group">
    	                        <button type="submit" class="btn btn-primary">Submit</button>
    	                        <a href="{{ route('admin.Supportlist')}}" class="btn btn-default"><i class="icon-refresh"></i> {{ trans("Cancel") }}</a>
    	                    </div>
    	                </div>
    	            </div>
                {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
</div>
<?php $constant = ''; ?>

<script type="text/javascript">
    $(document).ready(function() {
        CKEDITOR.replace('message', {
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
@stop