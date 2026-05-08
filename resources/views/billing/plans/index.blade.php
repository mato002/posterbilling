@extends('admin.billing.layout')
@section('content')
<h1>Billing Plans</h1><a href="{{ route('admin.billing.plans.create') }}">Create Plan</a>
<ul>@foreach($plans as $plan)<li>{{ $plan->name }} - {{ $plan->price }} <a href="{{ route('admin.billing.plans.edit', $plan) }}">Edit</a></li>@endforeach</ul>
@endsection
