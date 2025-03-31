@extends('admin.layouts.default_layout')
@section('content')
<div class="header"> 
	<h1 class="page-header">
		
	</h1>
	<ol class="breadcrumb">
		<li><a href="#"><i class="fa fa-dashboard"></i> User Details</a></li>
		<li class="active">Purchase List </li>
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
       <th>Name</th>
       <th>No. Of Price</th>
       <th>Price</th>
       <th>Status</th>
       <th>Description</th>
     </tr>
   </thead>
   <tbody>
@foreach($purchase_list as $data)
     <tr>
     <td>{{$data->id}}</td>
       <td>{{$data->name}}</td>
       <th>{{$data->no_of_coin}}</th>
       <th>{{$data->price}}</th>
       <th>{{$data->status}}</th>
       <th>{{$data->description}}</th>
     </tr> 
@endforeach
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