@extends('admin.layouts.default_layout')
@section('content')
<div class="header">
    <h1 class="page-header">

	</h1>
    <ol class="breadcrumb">
        <li><a href="{{ Route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Transaction History</li>
    </ol>
</div>

<div id="page-inner">
    <div class="row">
		<div class="col-xs-12">
			<div class="panel panel-default">
				<div class="panel-body">
      
      {{ Form::open(['role' => 'form','url' => 'admin/coach-subscriptions','class' => 'form-inline',"method"=>"get",'onSubmit'=>'return checkDate();']) }}
                    {{ Form::hidden('display') }}
                        <div class="form-group">
                            <input type="text" name="name" value="{{ request('name') }}" class="form-control" placeholder="Coach/User Name">
                        </div>
                        <div class="form-group">
                                {{ Form::text('from', isset($request['from']) ? $request['from'] : '', ['id' => 'from', 'class' => 'form-control datepicker', 'placeholder' => 'From Date', 'autocomplete' => 'off']) }}
                            </div>
                            <div class="form-group">
                                {{ Form::text('to', isset($request['to']) ? $request['to'] : '', ['id' => 'to', 'class' => 'form-control datepicker', 'placeholder' => 'To Date', 'autocomplete' => 'off']) }}
                            </div>
                        <div class="form-group">
                            <input type="text" name="transaction_id" value="{{ request('transaction_id') }}" class="form-control" placeholder="Transaction ID">
                        </div>
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="{{ url()->current() }}" class="btn btn-default">Reset</a>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-body">
              
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Transaction ID</th>
                                    <th>Coach</th>
                                    <th>Payment Type</th>
                                    <th>Phone No.</th>
                                    <th>User</th>
                                    <th>Amount</th>
                                    <th>Admin Fee</th>
                                    <th>Status</th>
                                    <th>Created ON</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($subscriptions as $sub)
                                <tr>
                                    <td>{{ $sub->id }}</td>
                                    <td>{{ $sub->stripe_charge_id ?? '-' }}</td>
                                    <td>{{ $sub->coach->full_name ?? '-' }}</td>
                                    <td>Stripe</td>
                                    <td>+{{ $sub->coach->phone_number ?? '-' }}</td>
                                    <td>{{ $sub->user->full_name ?? '-' }}</td>
                                    <td>${{ $sub->amount }}</td>
                                    <td>${{ $sub->admin_fee }}</td>
                                    <td>
                                        @if($sub->payment_status == 1)
                                            <span class="label label-success">Success</span>
                                        @else
                                            <span class="label label-danger">Failed</span>
                                        @endif
                                    </td>
                                    <td>{{ $sub->created_at }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center"><strong>No record found!</strong></td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                        <div class="box-footer clearfix">
                            {{ $subscriptions->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection