@extends('admin.billing.layout')
@section('content')
<h1>Subscription #{{ $subscription->id }}</h1>
<p>{{ $subscription->customer_name }} | {{ $subscription->customer_email }} | {{ $subscription->status }}</p>
<p>Plan: {{ $subscription->plan->name ?? 'N/A' }}</p>
<p>Card: {{ $subscription->card_brand }} ****{{ $subscription->card_last_four }}</p>
<p>Next Billing: {{ $subscription->next_billing_at }}</p>
<p>Service Eligible: {{ $subscription->isServiceEligible() ? 'yes' : 'no' }}</p>
<p>Provider: {{ $subscription->provider_name }}</p>
<h3>Recent Attempts</h3>
<ul>
@foreach($subscription->paymentAttempts->take(5) as $attempt)
    <li>
        Ref: {{ $attempt->provider_reference ?: 'N/A' }} |
        Status: {{ $attempt->status }} |
        Code: {{ $attempt->provider_response_code ?: 'N/A' }} |
        Normalized reason: {{ $attempt->failure_reason ?: 'none' }}
    </li>
@endforeach
</ul>
@endsection
