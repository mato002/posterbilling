@extends('layouts.auth-split')

@section('title', 'Billing Engine · Reset Password')

@section('trust_title')
    Recover account access
@endsection

@section('trust_lead')
    We send a signed, time-limited link so you can set a new password without exposing credentials over email.
@endsection

@section('trust_card_title')
    Security note
@endsection

@section('trust_card')
    <p class="mt-3 text-sm leading-6 text-slate-300">
        Reset links expire automatically. If you did not request a reset, you can ignore the email—your account stays protected.
    </p>
@endsection

@section('heading')
    Forgot password
@endsection

@section('subheading')
    Enter your email and we will send a link to choose a new password.
@endsection

@section('content')
    <x-auth-session-status class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700" :status="session('status')" />

    <form id="forgotForm" method="POST" action="{{ route('password.email') }}" class="space-y-5">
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

        <button
            id="submitBtn"
            type="submit"
            class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-60"
        >
            <span id="submitLabel">Email reset link</span>
            <span id="submitLoading" class="hidden">Sending...</span>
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
            const form = document.getElementById('forgotForm');
            const btn = document.getElementById('submitBtn');
            const label = document.getElementById('submitLabel');
            const loading = document.getElementById('submitLoading');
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
