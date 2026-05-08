@extends('admin.billing.layout')
@section('title', 'Recurring Billing Dashboard')
@section('page_title', 'Dashboard')
@section('content')
<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([['Active Subscriptions','0'],['Monthly Recurring Revenue','KES 0.00'],['Due Today','0'],['Failed Payments','0'],['Partial Payments','0'],['Suspended Accounts','0'],['Total Collected','KES 0.00'],['Recovery Rate','0%']] as [$label, $value])
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ $value }}</p>
        </div>
    @endforeach
</div>
<div class="mt-8 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
    <h3 class="text-lg font-semibold text-slate-950">Billing Operations Overview</h3>
    <p class="mt-1 text-sm text-slate-500">Monitor recurring charges, collections, failed payments, and recovery workflows across any business model.</p>
    <div class="mt-6 rounded-lg border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">No operational activity is available yet.</div>
</div>
@endsection
