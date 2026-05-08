@extends('admin.billing.layout')
@section('title', 'Plans & Pricing')
@section('page_title', 'Plans & Pricing')
@section('content')
<div class="space-y-6">
    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <p class="max-w-3xl text-sm text-slate-600">Configure reusable pricing plans for subscription, installment, membership, rent, school fee, SaaS, and asset financing billing models.</p>
        <div class="mt-5 grid gap-3 md:grid-cols-[1fr_auto]">
            <input class="rounded-lg border border-slate-300 px-4 py-2 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" type="search" placeholder="Search records...">
            <button class="rounded-lg bg-slate-950 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800" type="button">Filter</button>
        </div>
    </div>
    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                        <th class="px-4 py-3 text-left font-semibold">Plan</th>
                        <th class="px-4 py-3 text-left font-semibold">Billing Cycle</th>
                        <th class="px-4 py-3 text-left font-semibold">Price</th>
                        <th class="px-4 py-3 text-left font-semibold">Currency</th>
                        <th class="px-4 py-3 text-left font-semibold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr>
                    <td class="px-4 py-10 text-center text-slate-500" colspan="5">No records found for this section yet.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
