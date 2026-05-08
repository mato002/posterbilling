@extends('billing-test.layout')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white shadow-xl sm:rounded-2xl overflow-hidden">
        <div class="px-6 py-8 sm:p-10">
            <div class="text-center mb-10">
                <h3 class="text-3xl leading-9 font-extrabold text-gray-900 tracking-tight">Step 1: Setup Customer Details</h3>
                <p class="mt-4 text-sm text-gray-500">Provide basic customer information and billing settings to start the test flow.</p>
            </div>
            
            <form action="{{ route('billing_test.store') }}" method="POST" class="space-y-8">
                @csrf
                
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 uppercase tracking-wide">Customer Name</label>
                        <input type="text" name="customer_name" required class="mt-2 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-base border-gray-300 rounded-lg py-3 px-4 border" value="John Doe">
                    </div>
                    
                    <div class="grid grid-cols-1 gap-y-6 sm:grid-cols-2 sm:gap-x-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 uppercase tracking-wide">Email</label>
                            <input type="email" name="customer_email" required class="mt-2 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-base border-gray-300 rounded-lg py-3 px-4 border" value="john@example.com">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 uppercase tracking-wide">Phone</label>
                            <input type="text" name="customer_phone" class="mt-2 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-base border-gray-300 rounded-lg py-3 px-4 border" value="+254700000000">
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-200 pt-8 space-y-6">
                    <div class="grid grid-cols-1 gap-y-6 sm:grid-cols-2 sm:gap-x-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 uppercase tracking-wide">Billing Amount (KES)</label>
                            <input type="number" step="0.01" name="amount" required class="mt-2 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-base border-gray-300 rounded-lg py-3 px-4 border" value="2000.00">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 uppercase tracking-wide">Billing Cycle</label>
                            <select name="billing_cycle" class="mt-2 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-base border-gray-300 rounded-lg py-3 px-4 border">
                                <option value="monthly" selected>Monthly</option>
                                <option value="weekly">Weekly</option>
                                <option value="daily">Daily</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="pt-6">
                    <button type="submit" class="w-full flex justify-center py-4 px-4 border border-transparent shadow-lg text-lg font-bold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors">
                        Continue to Card Verification &rarr;
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
