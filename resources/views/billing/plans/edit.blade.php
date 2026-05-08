@extends('admin.billing.layout')
@section('content')
<h1>Edit Billing Plan</h1>
<form method="POST" action="{{ route('admin.billing.plans.update', $plan) }}">@csrf @method('PUT')
<input name="name" value="{{ $plan->name }}" required><br><br><textarea name="description">{{ $plan->description }}</textarea><br><br>
<input type="number" step="0.01" name="price" value="{{ $plan->price }}" required><br><br>
<select name="billing_cycle"><option value="monthly" @selected($plan->billing_cycle==='monthly')>monthly</option><option value="weekly" @selected($plan->billing_cycle==='weekly')>weekly</option><option value="daily" @selected($plan->billing_cycle==='daily')>daily</option></select><br><br>
<button type="submit">Update</button></form>
@endsection
