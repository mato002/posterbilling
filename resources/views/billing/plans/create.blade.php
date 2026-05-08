@extends('admin.billing.layout')
@section('content')
<h1>Create Billing Plan</h1>
<form method="POST" action="{{ route('admin.billing.plans.store') }}">@csrf
<input name="name" required><br><br><textarea name="description"></textarea><br><br>
<input type="number" step="0.01" name="price" required><br><br>
<select name="billing_cycle"><option>monthly</option><option>weekly</option><option>daily</option></select><br><br>
<input name="currency" value="KES"><br><br><button type="submit">Save</button></form>
@endsection
