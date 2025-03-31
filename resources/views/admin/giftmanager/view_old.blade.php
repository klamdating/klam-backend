@extends('admin.layouts.default_layout')
@section('content')
<div class="header"> 
	<h1 class="page-header">
		
	</h1>
	<ol class="breadcrumb">
		<li><a href="#"><i class="fa fa-dashboard"></i> User Details</a></li>
		<li class="active">Gift Manager </li>
	</ol>         
</div>

<div class="header"> 
	<h1 class="page-header">
		
	</h1>
	<ol class="breadcrumb">
    <div class="container">
 
 <table class="table table-hover">
   <thead>
     <tr>
       <th>ID</th>
       <th>Gift Name</th>
       <th>Gift Image</th>
       <th>Price</th>
       <th>Description</th>
       <th>Status</th>
       <th>Gift Type</th>
     </tr>
   </thead>
   <tbody>

     <tr>
       <td>{{$data->id}}</td>
       <td>{{$data->gift_name}}</td>
       <th><img src="{{ url("public/uploads/giftmanager/".$data->gift_image) }}" width="50"></th>
       <th>{{$data->total_price_in_coin}}</th>
       <th>{{$data->description}}</th>
       <th>{{$data->status}}</th>
       <th>{{$data->gift_type}}</th>
     </tr> 

</table>
</div>
	</ol>         
</div>

<!-- End  Kitchen Sink -->
</div>

</div>
</div>

<link href="{{ asset('public/assets/css/bootstrap-datepicker.min.css') }}" rel="stylesheet" />
<script src="{{ asset('public/assets/js/bootstrap-datepicker.min.js') }}"></script>
<script type="text/javascript">
	 $(function () {
		 $('.datepicker').datepicker({format: "yyyy-mm-dd",clearBtn:true});
	 });
</script>
	  
	  
@stop