@extends('billing.layout')

@section('page_title', 'Card setup return')

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-lg">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-700">✓</div>
        <h1 class="text-xl font-bold text-slate-900">You’re back from checkout</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-600">
            This page only means your browser returned from the payment step. If you completed card entry on Paystack, your card is now bound for recurring billing and your subscription should be active. If you closed Paystack before paying, your subscription may still be awaiting a card.
        </p>
        <p class="mt-4 text-xs text-slate-500">Check your email or the admin subscriptions list to confirm status.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('billing.subscribe') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Try again</a>
            <a href="{{ url('/') }}" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Home</a>
        </div>
    </div>
@endsection
