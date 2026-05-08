@extends('billing-test.layout')

@section('content')
<div class="max-w-2xl mx-auto text-center mt-12">
    @if($status === 'success')
        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100">
            <svg class="h-6 w-6 text-green-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <h3 class="mt-2 text-lg leading-6 font-medium text-gray-900">Card Verified Successfully</h3>
        <p class="mt-1 text-sm text-gray-500">Your card has been tokenized and stored securely.</p>
    @else
        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
            <svg class="h-6 w-6 text-red-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </div>
        <h3 class="mt-2 text-lg leading-6 font-medium text-gray-900">Verification Failed</h3>
        <p class="mt-1 text-sm text-gray-500">We could not verify the card. Please try again or use another payment method.</p>
    @endif

    <div class="mt-6">
        <a href="{{ route('billing_test.show', $subscription) }}" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700">
            Return to Subscription Dashboard
        </a>
    </div>
</div>
@endsection
