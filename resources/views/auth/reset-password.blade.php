@extends('layouts.auth-split')

@section('title', 'Billing Engine · New Password')

@section('trust_title')
    Set a strong password
@endsection

@section('trust_lead')
    Choose a unique password for your billing account. We never store your password in plain text.
@endsection

@section('trust_card_title')
    Password hygiene
@endsection

@section('trust_card')
    <ul class="mt-3 space-y-2 text-sm text-slate-300">
        <li class="flex gap-2"><span class="text-emerald-400">✔</span> Use at least 8 characters</li>
        <li class="flex gap-2"><span class="text-emerald-400">✔</span> Mix letters, numbers, and symbols</li>
        <li class="flex gap-2"><span class="text-emerald-400">✔</span> Avoid reusing passwords from other sites</li>
    </ul>
@endsection

@section('heading')
    Reset password
@endsection

@section('subheading')
    Enter your email and choose a new password for your account.
@endsection

@section('content')
    <form id="resetForm" method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $request->email) }}"
                required
                autofocus
                autocomplete="username"
                class="w-full rounded-xl border px-4 py-3 text-sm text-slate-800 outline-none transition focus:ring-2 focus:ring-indigo-200 {{ $errors->has('email') ? 'border-red-300 focus:border-red-400' : 'border-slate-300 focus:border-indigo-500' }}"
                placeholder="you@company.com"
            >
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-medium text-slate-700">New password</label>
            <div class="relative">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    class="w-full rounded-xl border px-4 py-3 pr-12 text-sm text-slate-800 outline-none transition focus:ring-2 focus:ring-indigo-200 {{ $errors->has('password') ? 'border-red-300 focus:border-red-400' : 'border-slate-300 focus:border-indigo-500' }}"
                    placeholder="New password"
                >
                <button type="button" data-toggle-target="password" class="toggle-pw absolute inset-y-0 right-0 px-4 text-xs font-semibold text-slate-500 hover:text-slate-700 focus:outline-none" aria-label="Toggle password visibility">Show</button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="password_confirmation" class="mb-2 block text-sm font-medium text-slate-700">Confirm password</label>
            <div class="relative">
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    class="w-full rounded-xl border px-4 py-3 pr-12 text-sm text-slate-800 outline-none transition focus:ring-2 focus:ring-indigo-200 {{ $errors->has('password_confirmation') ? 'border-red-300 focus:border-red-400' : 'border-slate-300 focus:border-indigo-500' }}"
                    placeholder="Confirm new password"
                >
                <button type="button" data-toggle-target="password_confirmation" class="toggle-pw absolute inset-y-0 right-0 px-4 text-xs font-semibold text-slate-500 hover:text-slate-700 focus:outline-none" aria-label="Toggle confirm password visibility">Show</button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button
            id="submitBtn"
            type="submit"
            class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-60"
        >
            <span id="submitLabel">Update password</span>
            <span id="submitLoading" class="hidden">Saving...</span>
        </button>

        @if (Route::has('login'))
            <p class="text-center text-sm text-slate-600">
                <a href="{{ route('login') }}" class="font-semibold text-indigo-700 hover:text-indigo-900">← Back to sign in</a>
            </p>
        @endif
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.toggle-pw').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var id = btn.getAttribute('data-toggle-target');
                    var input = document.getElementById(id);
                    if (!input) return;
                    var isPw = input.type === 'password';
                    input.type = isPw ? 'text' : 'password';
                    btn.textContent = isPw ? 'Hide' : 'Show';
                });
            });

            var form = document.getElementById('resetForm');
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
