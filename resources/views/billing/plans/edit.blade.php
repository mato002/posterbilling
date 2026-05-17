@extends('admin.billing.layout')
@section('title', 'Edit Plan')
@section('page_title', 'Edit Plan')
@section('content')
<div class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
    <form method="POST" action="{{ route('admin.billing.plans.update', $plan) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <label class="block"><span class="text-sm font-semibold text-slate-800">Name</span><input name="name" value="{{ old('name', $plan->name) }}" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></label>
        <label class="block"><span class="text-sm font-semibold text-slate-800">Description</span><textarea name="description" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">{{ old('description', $plan->description) }}</textarea></label>
        <label class="block"><span class="text-sm font-semibold text-slate-800">Price</span><input type="number" step="0.01" name="price" value="{{ old('price', $plan->price) }}" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></label>
        <label class="block"><span class="text-sm font-semibold text-slate-800">Billing cycle</span>
            <select name="billing_cycle" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                <option value="monthly" @selected(old('billing_cycle', $plan->billing_cycle) === 'monthly')>monthly</option>
                <option value="weekly" @selected(old('billing_cycle', $plan->billing_cycle) === 'weekly')>weekly</option>
                <option value="daily" @selected(old('billing_cycle', $plan->billing_cycle) === 'daily')>daily</option>
            </select>
        </label>
        <label class="block"><span class="text-sm font-semibold text-slate-800">Currency</span><input name="currency" value="{{ old('currency', $plan->currency) }}" maxlength="3" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm uppercase"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active))> Active</label>

        @include('billing.plans._partial-collection', ['plan' => $plan])

        <div class="flex gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-slate-950 px-4 py-2 text-sm font-semibold text-white">Update plan</button>
            <a href="{{ route('admin.billing.plans.index') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</a>
        </div>
    </form>
</div>
@endsection
