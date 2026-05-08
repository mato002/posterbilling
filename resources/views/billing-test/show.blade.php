@extends('billing-test.layout')

@section('content')
<div class="mb-8 flex justify-between items-start">
    <div>
        <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">Billing Test Console</h1>
        <p class="mt-2 text-sm text-gray-500">Manage and simulate payment lifecycles for this test subscription.</p>
    </div>
    <div>
        @if(config('billing.gateway_mode') === 'real')
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800 border border-purple-200">
                <span class="w-2 h-2 mr-2 bg-purple-500 rounded-full animate-pulse"></span>
                REAL GATEWAY MODE
            </span>
        @else
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-800 border border-gray-200">
                DEMO SIMULATION MODE
            </span>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- LEFT COLUMN -->
    <div class="lg:col-span-2 space-y-8">
        
        <!-- 1. Subscription Summary & 2. Card Status -->
        <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-100">
            <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <h3 class="text-lg font-bold text-gray-900">Subscription Summary</h3>
                <span class="px-3 py-1 text-xs font-bold uppercase tracking-wider rounded-full 
                    {{ $subscription->status === 'active' ? 'bg-green-100 text-green-800' : '' }}
                    {{ $subscription->status === 'pending_verification' ? 'bg-yellow-100 text-yellow-800' : '' }}
                    {{ $subscription->status === 'past_due' ? 'bg-red-100 text-red-800' : '' }}
                    {{ $subscription->status === 'cancelled' ? 'bg-gray-100 text-gray-800' : '' }}
                ">
                    {{ str_replace('_', ' ', $subscription->status) }}
                </span>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <div class="text-sm font-medium text-gray-500 mb-1">Customer</div>
                    <div class="font-semibold text-gray-900">{{ $subscription->customer_name }}</div>
                    <div class="text-sm text-gray-500">{{ $subscription->customer_email }}</div>
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-500 mb-1">Billing Details</div>
                    <div class="font-semibold text-gray-900">{{ strtoupper($subscription->plan->currency) }} {{ number_format($subscription->plan->price, 2) }} / {{ ucfirst($subscription->plan->billing_cycle) }}</div>
                    <div class="text-sm text-gray-500">Next Billing: {{ $subscription->next_billing_at ? $subscription->next_billing_at->format('M d, Y') : 'N/A' }}</div>
                </div>
            </div>
            
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium text-gray-500 mb-1">Payment Method</div>
                        @if($subscription->provider_card_token)
                            <div class="flex items-center text-sm font-semibold text-gray-900">
                                <svg class="w-6 h-6 mr-2 text-indigo-500" fill="currentColor" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
                                {{ $subscription->card_brand }} ending in {{ $subscription->card_last_four }}
                            </div>
                        @else
                            <div class="text-sm text-gray-500 italic">No card verified yet.</div>
                        @endif
                    </div>
                    <div>
                        @if($subscription->provider_card_token)
                            <span class="px-2 py-1 text-xs font-bold uppercase rounded bg-green-100 text-green-700">Verified</span>
                        @else
                            <span class="px-2 py-1 text-xs font-bold uppercase rounded bg-red-100 text-red-700">Unverified</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Current / Latest Invoice -->
        @php $currentInvoice = $subscription->invoices()->latest()->first(); @endphp
        <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-100">
            <div class="px-6 py-5 border-b border-gray-100 bg-gray-50">
                <h3 class="text-lg font-bold text-gray-900">Latest Invoice</h3>
            </div>
            <div class="p-6">
                @if($currentInvoice)
                    <div class="flex flex-col md:flex-row justify-between items-center mb-6">
                        <div>
                            <div class="text-sm font-medium text-gray-500">Invoice Number</div>
                            <div class="text-lg font-bold text-gray-900">{{ $currentInvoice->invoice_number }}</div>
                        </div>
                        <div class="mt-4 md:mt-0">
                            <span class="px-4 py-2 text-sm font-bold uppercase tracking-wider rounded-full 
                                {{ $currentInvoice->status === 'paid' ? 'bg-green-100 text-green-800' : '' }}
                                {{ $currentInvoice->status === 'partially_paid' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                {{ $currentInvoice->status === 'unpaid' ? 'bg-red-100 text-red-800' : '' }}
                            ">
                                {{ str_replace('_', ' ', $currentInvoice->status) }}
                            </span>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-4 gap-4 text-center divide-x divide-gray-100 border-t border-gray-100 pt-6">
                        <div>
                            <div class="text-xs text-gray-500 uppercase tracking-wider">Amount Due</div>
                            <div class="text-xl font-bold text-gray-900 mt-1">{{ number_format($currentInvoice->amount_due, 2) }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500 uppercase tracking-wider">Amount Paid</div>
                            <div class="text-xl font-bold text-green-600 mt-1">{{ number_format($currentInvoice->amount_paid, 2) }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500 uppercase tracking-wider">Balance</div>
                            <div class="text-xl font-bold text-red-600 mt-1">{{ number_format($currentInvoice->balance, 2) }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500 uppercase tracking-wider">Status</div>
                            <div class="text-sm font-bold mt-2">
                                <span class="px-3 py-1 rounded-full uppercase tracking-wider 
                                    {{ $currentInvoice->status === 'paid' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $currentInvoice->status === 'partially_paid' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                    {{ $currentInvoice->status === 'unpaid' ? 'bg-red-100 text-red-800' : '' }}
                                    {{ $currentInvoice->status === 'failed' ? 'bg-orange-100 text-orange-800' : '' }}
                                ">
                                    {{ str_replace('_', ' ', $currentInvoice->status) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-6 border-t border-gray-100">
                        <div class="flex justify-between items-end mb-2">
                            <div class="text-sm font-medium text-gray-700">Recovery Progress</div>
                            <div class="text-sm text-gray-500">
                                KSh {{ number_format($currentInvoice->amount_paid, 2) }} recovered out of KSh {{ number_format($currentInvoice->amount_due, 2) }}
                            </div>
                        </div>
                        @php
                            $progress = $currentInvoice->amount_due > 0 ? round(($currentInvoice->amount_paid / $currentInvoice->amount_due) * 100) : 0;
                        @endphp
                        <div class="w-full bg-gray-200 rounded-full h-2.5">
                            <div class="bg-indigo-600 h-2.5 rounded-full transition-all duration-500" style="width: {{ $progress }}%"></div>
                        </div>
                        <div class="text-right mt-1 text-xs text-gray-500 font-bold">{{ $progress }}% recovered</div>
                    </div>
                @else
                    <div class="text-center py-6 text-gray-500">
                        <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        No invoices generated for this subscription yet.
                    </div>
                @endif
            </div>
        </div>

        <!-- 5. Payment Attempts Table -->
        <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-100">
            <div class="px-6 py-5 border-b border-gray-100 bg-gray-50">
                <h3 class="text-lg font-bold text-gray-900">Payment Attempts</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-white">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Attempted</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Paid</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Reason</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($subscription->paymentAttempts()->latest()->get() as $attempt)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $attempt->attempted_at->format('M d, H:i') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ str_replace('_', ' ', Str::title($attempt->attempt_type)) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">{{ number_format($attempt->attempted_amount, 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm {{ $attempt->successful_amount > 0 ? 'text-green-600 font-bold' : 'text-gray-500' }}">{{ number_format($attempt->successful_amount, 2) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 inline-flex text-xs font-bold uppercase rounded-full 
                                    {{ $attempt->status === 'successful' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $attempt->status === 'failed' ? 'bg-red-100 text-red-800' : '' }}
                                    {{ $attempt->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                ">
                                    {{ $attempt->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">{{ $attempt->failure_reason ? str_replace('_', ' ', ucfirst($attempt->failure_reason)) : '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 whitespace-nowrap text-sm text-gray-500 text-center">No payment attempts found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- RIGHT COLUMN -->
    <div class="space-y-8">
        
        <!-- 4. ACTION BUTTONS -->
        <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-100">
            <div class="px-6 py-5 border-b border-gray-100 bg-gray-50">
                <h3 class="text-lg font-bold text-gray-900">Console Actions</h3>
            </div>
            <div class="p-6 space-y-4">
                
                @if(config('billing.gateway_mode') !== 'real')
                <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                    <label class="block text-sm font-bold text-gray-900 mb-2">Demo Simulation Scenario</label>
                    <select id="scenario-selector" class="block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md shadow-sm">
                        <option value="full_success">Full payment success</option>
                        <option value="insufficient_funds_then_partial_success">Insufficient funds then partial success</option>
                        <option value="full_failure">Full payment failure</option>
                        <option value="expired_card">Expired card</option>
                        <option value="invalid_card">Invalid card</option>
                    </select>
                </div>
                @endif

                <a href="{{ route('billing_test.verify_card', $subscription) }}" class="flex w-full items-center justify-center px-4 py-3 border border-indigo-600 rounded-xl shadow-sm text-sm font-bold text-indigo-600 bg-white hover:bg-indigo-50 transition-colors">
                    <svg class="mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                    Verify Card
                </a>

                @if($subscription->status === 'active' || $subscription->status === 'past_due')
                    <form action="{{ route('billing_test.bill_now', $subscription) }}" method="POST">
                        @csrf
                        <input type="hidden" name="scenario" value="full_success" class="scenario-input">
                        <button type="submit" class="w-full flex items-center justify-center px-4 py-3 border border-transparent rounded-xl shadow-md text-sm font-bold text-white bg-green-600 hover:bg-green-700 transition-colors">
                            <svg class="mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Bill Now
                        </button>
                    </form>
                    
                    @if(optional($currentInvoice)->balance > 0)
                    <form action="{{ route('billing_test.retry_balance', $subscription) }}" method="POST">
                        @csrf
                        <input type="hidden" name="scenario" value="full_success" class="scenario-input">
                        <button type="submit" class="w-full flex items-center justify-center px-4 py-3 border border-transparent rounded-xl shadow-md text-sm font-bold text-white bg-yellow-500 hover:bg-yellow-600 transition-colors">
                            <svg class="mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            Retry Balance
                        </button>
                    </form>
                    @endif

                    <form action="{{ route('billing_test.simulate_next_cycle', $subscription) }}" method="POST">
                        @csrf
                        <input type="hidden" name="scenario" value="full_success" class="scenario-input">
                        <button type="submit" class="w-full flex items-center justify-center px-4 py-3 border border-gray-300 rounded-xl shadow-sm text-sm font-bold text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                            <svg class="mr-2 h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            Simulate Next Cycle
                        </button>
                    </form>
                @endif

                @if($subscription->status !== 'cancelled')
                <div class="pt-4 mt-4 border-t border-gray-100">
                    <form action="{{ route('billing_test.cancel', $subscription) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel?');">
                        @csrf
                        <button type="submit" class="w-full flex items-center justify-center px-4 py-3 border border-red-200 rounded-xl text-sm font-bold text-red-600 bg-red-50 hover:bg-red-100 transition-colors">
                            Cancel Subscription
                        </button>
                    </form>
                </div>
                @endif
            </div>
        </div>

        <!-- 6. Timeline -->
        <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-100">
            <div class="px-6 py-5 border-b border-gray-100 bg-gray-50">
                <h3 class="text-lg font-bold text-gray-900">Event Timeline</h3>
            </div>
            <div class="p-6">
                @php
                    $events = collect();
                    $events->push((object)['type' => 'created', 'date' => $subscription->created_at, 'data' => null]);
                    if ($subscription->provider_card_token) {
                        $events->push((object)['type' => 'verified', 'date' => $subscription->card_verified_at, 'data' => null]);
                    }
                    foreach($subscription->invoices()->get() as $inv) {
                        $events->push((object)['type' => 'invoice', 'date' => $inv->created_at, 'data' => $inv]);
                    }
                    foreach($subscription->paymentAttempts()->get() as $att) {
                        $events->push((object)['type' => 'attempt', 'date' => $att->created_at, 'data' => $att]);
                    }
                    $events = $events->sortByDesc('date');
                @endphp
                <ul class="space-y-4">
                    @foreach($events as $event)
                        @if($event->type === 'created')
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-2 w-2 mt-2 rounded-full bg-blue-500"></div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-900">Subscription Created</p>
                                <p class="text-xs text-gray-500">{{ $event->date->format('M d, Y H:i:s') }}</p>
                            </div>
                        </li>
                        @elseif($event->type === 'verified')
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-2 w-2 mt-2 rounded-full bg-green-500"></div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-900">Card Verified</p>
                                <p class="text-xs text-gray-500">{{ $event->date->format('M d, Y H:i:s') }}</p>
                            </div>
                        </li>
                        @elseif($event->type === 'invoice')
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-2 w-2 mt-2 rounded-full bg-purple-500"></div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-900">Invoice Generated ({{ $event->data->invoice_number }})</p>
                                <p class="text-xs text-gray-500">{{ $event->date->format('M d, Y H:i:s') }}</p>
                            </div>
                        </li>
                        @elseif($event->type === 'attempt')
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-2 w-2 mt-2 rounded-full {{ $event->data->status === 'successful' ? 'bg-green-500' : 'bg-red-500' }}"></div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-900">
                                    {{ str_replace('_', ' ', Str::title($event->data->attempt_type)) }}: 
                                    {{ ucfirst($event->data->status) }} 
                                    @if($event->data->status === 'successful')
                                        ({{ number_format($event->data->successful_amount, 2) }})
                                    @else
                                        ({{ number_format($event->data->attempted_amount, 2) }} - {{ str_replace('_', ' ', $event->data->failure_reason) }})
                                    @endif
                                </p>
                                <p class="text-xs text-gray-500">{{ $event->date->format('M d, Y H:i:s') }}</p>
                            </div>
                        </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selector = document.getElementById('scenario-selector');
        if (selector) {
            selector.addEventListener('change', function(e) {
                document.querySelectorAll('.scenario-input').forEach(input => {
                    input.value = e.target.value;
                });
            });
        }
    });
</script>
@endsection
