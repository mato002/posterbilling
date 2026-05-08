@extends('layouts.auth-split')

@section('title', 'Billing Engine Login')

@section('heading')
    Welcome Back
@endsection

@section('subheading')
    Sign in to access the billing platform.
@endsection

@section('content')
    <x-auth-session-status class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700" :status="session('status')" />

    <form id="loginForm" method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                class="w-full rounded-xl border px-4 py-3 text-sm text-slate-800 outline-none transition focus:ring-2 focus:ring-indigo-200 {{ $errors->has('email') ? 'border-red-300 focus:border-red-400' : 'border-slate-300 focus:border-indigo-500' }}"
                placeholder="you@company.com"
            >
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
            <div class="relative">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="w-full rounded-xl border px-4 py-3 pr-12 text-sm text-slate-800 outline-none transition focus:ring-2 focus:ring-indigo-200 {{ $errors->has('password') ? 'border-red-300 focus:border-red-400' : 'border-slate-300 focus:border-indigo-500' }}"
                    placeholder="Enter your password"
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

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-slate-600">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" {{ old('remember') ? 'checked' : '' }}>
                <span>Remember Me</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">Forgot Password</a>
            @endif
        </div>

        <button
            id="submitBtn"
            type="submit"
            class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-60"
        >
            <span id="submitLabel">Sign In</span>
            <span id="submitLoading" class="hidden">Signing in...</span>
        </button>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const passwordInput = document.getElementById('password');
            const togglePasswordBtn = document.getElementById('togglePassword');
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');
            const submitLabel = document.getElementById('submitLabel');
            const submitLoading = document.getElementById('submitLoading');

            if (togglePasswordBtn && passwordInput) {
                togglePasswordBtn.addEventListener('click', function () {
                    const isPassword = passwordInput.type === 'password';
                    passwordInput.type = isPassword ? 'text' : 'password';
                    togglePasswordBtn.textContent = isPassword ? 'Hide' : 'Show';
                });
            }

            if (loginForm) {
                loginForm.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitLabel.classList.add('hidden');
                    submitLoading.classList.remove('hidden');
                });
            }
        });
    </script>
@endpush
