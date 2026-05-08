@extends('billing.layout')
@section('content')
<h1>Universal Subscription Billing</h1>
<p>
    @if($gatewayMode === 'demo')
        <strong>DEMO SIMULATION MODE</strong>
    @else
        <strong>REAL GATEWAY MODE</strong>
    @endif
</p>
<p>Active gateway: <strong>{{ $activeGateway }}</strong> | Verification method: <strong>{{ $verificationMethod }}</strong></p>
<form method="POST" action="{{ route('billing.subscribe.store') }}">
    @csrf
    <select name="billing_plan_id" required>
        @foreach($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }} - {{ $plan->currency }} {{ $plan->price }}</option>@endforeach
    </select><br><br>
    <input name="customer_name" placeholder="Full name" required><br><br>
    <input name="customer_phone" placeholder="Phone" required><br><br>
    <input type="email" name="customer_email" placeholder="Email" required><br><br>
    <textarea name="service_address" placeholder="Service address" required></textarea><br><br>
    <input name="billable_type" placeholder="Billable type (e.g. App\\Models\\PosterOrder)"><br><br>
    <input name="billable_id" placeholder="Billable id"><br><br>
    @if($gatewayMode === 'demo')
        <label>Demo verification mode</label>
        <select name="demo_mode">
            <option value="success">success</option>
            <option value="failed_verification">failed_verification</option>
        </select><br><br>
        <label>Demo charge mode</label>
        <select name="demo_charge_mode">
            <option value="success">success</option>
            <option value="insufficient_funds">insufficient_funds</option>
            <option value="insufficient_funds_then_success">insufficient_funds_then_success</option>
            <option value="expired_card">expired_card</option>
            <option value="invalid_card">invalid_card</option>
        </select><br><br>
    @endif
    <label><input type="checkbox" name="accept_mandate" value="1" required> I accept recurring billing mandate.</label><br><br>
    <button type="submit">Verify Card & Subscribe</button>
</form>
@endsection
