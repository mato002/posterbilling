@extends('layouts.auth-split')

@section('title', 'Billing Engine · Confirm Access')

@section('trust_title')
    Sensitive action
@endsection

@section('trust_lead')
    Re-entering your password helps protect subscription changes, payment methods, and customer data in the admin console.
@endsection

@section('trust_card_title')
    Session security
@endsection

@section('trust_card')
    <p class="mt-3 text-sm leading-6 text-slate-300">
        This check uses your existing session. Sign out from shared devices when you are finished.
    </p>
@endsection

@section('heading')
    Confirm password
@endsection

@section('subheading')
    This is a secure area. Please confirm your password before continuing.
@endsection

@section('content')
    <form id="confirmForm" method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
            <div class="relative">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    autofocus
                    class="w-full rounded-xl border px-4 py-3 pr-12 text-sm text-slate-800 outline-none transition focus:ring-2 focus:ring-indigo-200 {{ $errors->has('password') ? 'border-red-300 focus:border-red-400' : 'border-slate-300 focus:border-indigo-500' }}"
                    placeholder="Your current password"
                >
                <button
                    type="button"
                    id="togglePassword"
                    class="absolute inset-y-0 right-0 px-4 text-xs font-semibold text-slate-500 hover:text-slate-700 focus:outline-none"
                    aria-label="Toggle password visibility"
                >
                    Show
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <button
            id="submitBtn"
            type="submit"
            class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-60"
        >
            <span id="submitLabel">Confirm</span>
            <span id="submitLoading" class="hidden">Verifying...</span>
        </button>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var passwordInput = document.getElementById('password');
            var togglePasswordBtn = document.getElementById('togglePassword');
            if (togglePasswordBtn && passwordInput) {
                togglePasswordBtn.addEventListener('click', function () {
                    var isPassword = passwordInput.type === 'password';
                    passwordInput.type = isPassword ? 'text' : 'password';
                    togglePasswordBtn.textContent = isPassword ? 'Hide' : 'Show';
                });
            }

            var form = document.getElementById('confirmForm');
            var submitBtn = document.getElementById('submitBtn');
            var submitLabel = document.getElementById('submitLabel');
            var submitLoading = document.getElementById('submitLoading');
            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitLabel.classList.add('hidden');
                    submitLoading.classList.remove('hidden');
                });
            }
        });
    </script>
@endpush
