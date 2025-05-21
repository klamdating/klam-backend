@extends('admin.layouts.default_layout')
@section('content')

@php
use Carbon\Carbon;

$transaction_id = $searchVariable['transaction_id'] ?? '';
$subscription_plan_id = $searchVariable['subscription_plan_id'] ?? '';
@endphp

<div class="header">
    <h1 class="page-header">Payment</h1>
    <ol class="breadcrumb">
        <li><a href="{{ url('admin/dashboard') }}">Home</a></li>
        <li class="active">{{ __('Payment') }}</li>
    </ol>
</div>

<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">
                    {{ Form::open(['role' => 'form', 'route' => 'Payments.index', 'class' => 'form-inline', 'method' => 'get']) }}
                    {{ Form::hidden('display') }}

                    <div class="form_row">
                        <div class="form_fields">
                            <div class="form-group">
                                {{ Form::text('transaction_id', $transaction_id, [
                                    'id' => 'transaction_id',
                                    'class' => 'form-control',
                                    'placeholder' => 'Transaction Id'
                                ]) }}
                            </div>

                            <div class="form-group">
                                {{ Form::select('subscription_plan_id',
                                    [null => __('Please select subscription plan')] + $subscriptionPlans,
                                    $subscription_plan_id,
                                    ['class' => 'form-control']
                                ) }}
                            </div>
                        </div>

                        <div class="form-action">
                            <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
                            <a href="{{ route('Payments.index') }}" class="btn btn-primary" style="margin-right:5px;">
                                <i class="fa fa-refresh"></i> {{ __('Reset') }}
                            </a>

                            @can('PAYMENT_MANAGEMENT_DOWNLOAD_CSV')
                            <a
                                title="Download CSV"
                                href="{{ url('admin/payments/csv') . '?' . http_build_query([
                                    'transaction_id' => $transaction_id,
                                    'subscription_plan_id' => $subscription_plan_id,
                                    'sortBy' => $sortBy,
                                    'order' => $order
                                ]) }}"
                                class="btn btn-primary">
                                Download CSV
                            </a>
                            @endcan
                        </div>
                    </div>

                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>

    @php
        function sortLink($field, $label, $sortBy, $order, $query_string) {
            $newOrder = ($sortBy === $field && $order === 'desc') ? 'asc' : 'desc';
            $class = ($sortBy === $field)
                ? 'sorting ' . $order
                : 'sorting';

            return link_to_route(
                'Payments.index',
                __($label),
                array_merge(['sortBy' => $field, 'order' => $newOrder], $query_string),
                ['class' => $class]
            );
        }
    @endphp

    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">Payments</div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover" aria-describedby="mydesc">
                            <thead>
                                <tr>
                                    <th>{{ __('User Name') }}</th>
                                    <th>{{ sortLink('transaction_id', 'Transaction Id', $sortBy, $order, $query_string) }}</th>
                                    <th>{{ sortLink('subscription_plan_id', 'Subscription Plans', $sortBy, $order, $query_string) }}</th>
                                    <th>{{ sortLink('amount', 'Amount', $sortBy, $order, $query_string) }}</th>
                                    <th>{{ sortLink('created_at', 'Payment Date', $sortBy, $order, $query_string) }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($result as $record)
                                <tr>
                                    <td>{{ $record->user->full_name ?? '' }}</td>
                                    <td>{{ $record->transaction_id }}</td>
                                    <td>{{ $record->subscriptionPlans->plan_name ?? '' }}</td>
                                    <td>{{ '$' . $record->amount }}</td>
                                    <td>
                                        {{ $record->created_at ? $record->created_at->format('Y-m-d h:i:s A') : '' }}
                                    </td>
                                    <td>
                                        @can('PAYMENT_MANAGEMENT_VIEW')
                                        <a title="View"
                                           href="{{ url('admin/payments/view/' . $record->id) }}"
                                           class="btn btn-primary">
                                            <span class="fa fa-eye"></span>
                                        </a>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <strong>{{ __('No record found!') }}</strong>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>

                        <div class="box-footer clearfix">
                            @include('pagination.default', ['paginator' => $result])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@stop
