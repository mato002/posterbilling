@extends('admin.billing.layout')

@section('title', 'Customer Billing Profile | Recurring Billing Engine')
@section('page_title', 'Customer Billing Profile')
@section('eyebrow', 'Universal Recurring Billing Engine')

@section('content')
<div class="space-y-6">
    <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <p class="text-sm font-medium text-cyan-700">Customer profile</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950">{{ data_get($profile, 'customer.name') }}</h1>
        <p class="mt-2 text-sm text-slate-600">View subscriptions, invoices, payment methods, mandates, and payment history for this billing customer.</p>
        <div class="mt-4 grid gap-3 text-sm text-slate-700 sm:grid-cols-2 xl:grid-cols-4">
            <div><span class="font-semibold">Email:</span> {{ data_get($profile, 'customer.email') }}</div>
            <div><span class="font-semibold">Phone:</span> {{ data_get($profile, 'customer.phone') }}</div>
            <div><span class="font-semibold">Status:</span> {{ data_get($profile, 'customer.status') }}</div>
            <div><span class="font-semibold">Source Module:</span> {{ data_get($profile, 'customer.source_module') }}</div>
            <div><span class="font-semibold">Created:</span> {{ data_get($profile, 'customer.created_date') }}</div>
            <div><span class="font-semibold">Outstanding:</span> {{ data_get($profile, 'customer.outstanding_balance') }}</div>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach(data_get($profile, 'summary', []) as $card)
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="text-sm font-medium text-slate-500">{{ $card[0] }}</p>
                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950">{{ $card[1] }}</p>
            </div>
        @endforeach
    </section>

    @php
        $tables = [
            'Saved Payment Methods' => data_get($profile, 'payment_methods', collect()),
            'Mandates Accepted' => data_get($profile, 'mandates', collect()),
            'Subscriptions' => data_get($profile, 'subscriptions', collect()),
            'Invoices' => data_get($profile, 'invoices', collect()),
            'Payment History' => data_get($profile, 'attempts', collect()),
        ];
    @endphp

    @foreach($tables as $title => $rows)
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="text-base font-semibold text-slate-950">{{ $title }}</h3>
            </div>
            @include('admin.billing.partials.data-table', [
                'rows' => collect($rows),
                'showActions' => false,
                'emptyText' => 'No records available in this section.',
            ])
        </section>
    @endforeach

    <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h3 class="text-base font-semibold text-slate-950">Notes / Activity Timeline</h3>
        <ul class="mt-4 space-y-3 text-sm text-slate-700">
            @foreach(data_get($profile, 'timeline', collect()) as $entry)
                <li class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">{{ $entry }}</li>
            @endforeach
        </ul>
    </section>
</div>
@endsection
