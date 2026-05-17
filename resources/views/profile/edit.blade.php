@extends('admin.billing.layout')

@section('title', __('Profile').' | Recurring Billing Engine')
@section('page_title', __('Profile'))
@section('eyebrow', 'Account')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
        @include('profile.partials.update-profile-information-form')
    </div>

    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
        @include('profile.partials.update-password-form')
    </div>

    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
        @include('profile.partials.delete-user-form')
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.billing.dashboard') }}" class="rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            {{ __('Back to admin') }}
        </a>
    </div>
</div>
@endsection
