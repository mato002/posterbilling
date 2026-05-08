@extends('billing-test.layout')

@section('content')
<div class="mb-8 flex items-center justify-between">
    <h1 class="text-2xl font-semibold text-gray-900">Test Subscriptions</h1>
    <a href="{{ route('billing_test.setup') }}" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700">
        Create New Test
    </a>
</div>

<div class="bg-white shadow overflow-hidden sm:rounded-md">
    @if($subscriptions->isEmpty())
        <div class="px-4 py-5 sm:p-6 text-center text-gray-500">
            No test subscriptions found. Create one to get started.
        </div>
    @else
        <ul role="list" class="divide-y divide-gray-200">
            @foreach($subscriptions as $sub)
                <li>
                    <a href="{{ route('billing_test.show', $sub) }}" class="block hover:bg-gray-50">
                        <div class="px-4 py-4 sm:px-6">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-medium text-indigo-600 truncate">{{ $sub->customer_name }}</p>
                                <div class="ml-2 flex-shrink-0 flex">
                                    <p class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $sub->status === 'active' ? 'bg-green-100 text-green-800' : '' }}
                                        {{ $sub->status === 'pending_verification' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                        {{ $sub->status === 'past_due' ? 'bg-red-100 text-red-800' : '' }}
                                        {{ $sub->status === 'cancelled' ? 'bg-gray-100 text-gray-800' : '' }}
                                    ">
                                        {{ ucfirst(str_replace('_', ' ', $sub->status)) }}
                                    </p>
                                </div>
                            </div>
                            <div class="mt-2 sm:flex sm:justify-between">
                                <div class="sm:flex">
                                    <p class="flex items-center text-sm text-gray-500">
                                        {{ $sub->plan->name }} ({{ strtoupper($sub->plan->currency) }} {{ number_format($sub->plan->price, 2) }} / {{ $sub->plan->billing_cycle }})
                                    </p>
                                </div>
                                <div class="mt-2 flex items-center text-sm text-gray-500 sm:mt-0">
                                    <p>Next billing: {{ $sub->next_billing_at ? $sub->next_billing_at->format('M d, Y') : 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
