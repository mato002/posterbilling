@extends('layouts.auth-split')

@section('title', 'Billing Engine · Verify Email')

@section('trust_title')
    Verify your inbox
@endsection

@section('trust_lead')
    Email verification helps us reach you for billing alerts, failed payments, and security notices.
@endsection

@section('trust_card_title')
    Did not get the email?
@endsection

@section('trust_card')
    <p class="mt-3 text-sm leading-6 text-slate-300">
        Check spam or promotions folders. You can request another link below—each link stays valid for a limited time.
    </p>
@endsection

@section('heading')
    Verify your email
@endsection

@section('subheading')
    Thanks for signing up. Click the link in the email we sent to verify your address.
@endsection

@section('content')
    <p class="mb-4 text-sm leading-relaxed text-slate-600">
        If you did not receive the email, we will gladly send another.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm font-medium text-emerald-800">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form id="resendForm" method="POST" action="{{ route('verification.send') }}" class="flex-1">
            @csrf
            <button
                id="resendBtn"
                type="submit"
                class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
            >
                <span id="resendLabel">{{ __('Resend Verification Email') }}</span>
                <span id="resendLoading" class="hidden">Sending...</span>
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="flex-1 sm:flex-none">
            @csrf
            <button type="submit" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-200 sm:w-auto">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var form = document.getElementById('resendForm');
            var btn = document.getElementById('resendBtn');
            var label = document.getElementById('resendLabel');
            var loading = document.getElementById('resendLoading');
            if (form && btn) {
                form.addEventListener('submit', function () {
                    btn.disabled = true;
                    label.classList.add('hidden');
                    loading.classList.remove('hidden');
                });
            }
        });
    </script>
@endpush
