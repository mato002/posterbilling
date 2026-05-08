@extends('admin.billing.layout')
@section('content')
<h1>Billing Subscriptions</h1>
<ul>@foreach($subscriptions as $subscription)<li><a href="{{ route('admin.billing.subscriptions.show', $subscription) }}">#{{ $subscription->id }}</a> - {{ $subscription->customer_name }} - {{ $subscription->status }}</li>@endforeach</ul>
@endsection
