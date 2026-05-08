@extends('billing-test.layout')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-green-50 to-blue-50 py-12 px-4 sm:px-6 lg:px-8 flex items-center justify-center">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl overflow-hidden p-8">
        
        <!-- Mockup Card -->
        <div class="relative bg-gradient-to-tr from-emerald-600 to-emerald-400 rounded-xl p-6 text-white shadow-lg mb-8 transform hover:scale-105 transition-transform duration-300 ease-in-out">
            <div class="flex justify-between items-start mb-6">
                <div class="w-12 h-8 bg-yellow-400 rounded-md opacity-80 flex items-center justify-center">
                    <div class="w-8 h-4 border border-yellow-500 rounded-sm"></div>
                </div>
                <div class="text-lg font-bold tracking-wider">BANK</div>
            </div>
            
            <div class="mb-4">
                <div class="text-xl tracking-[0.2em] font-mono opacity-90" id="card-number-display">1234 5678 9012 3456</div>
            </div>
            
            <div class="flex justify-between items-end text-sm">
                <div>
                    <div class="text-xs opacity-70 uppercase tracking-wider mb-1">Cardholder Name</div>
                    <div class="font-semibold tracking-wide" id="card-name-display">JOHN DOE</div>
                </div>
                <div class="text-right">
                    <div class="text-xs opacity-70 uppercase tracking-wider mb-1">Expires</div>
                    <div class="font-semibold" id="card-expiry-display">12/24</div>
                </div>
            </div>
        </div>

        <div class="text-center mb-6">
            <h2 class="text-2xl font-extrabold text-gray-900 tracking-tight">External Gateway Checkout</h2>
            <p class="mt-2 text-sm text-gray-500">You are securely entering details on the provider's hosted page.</p>
        </div>

        <!-- Form -->
        <form action="{{ route('billing_test.gateway_callback', $subscription) }}" method="POST" class="space-y-5">
            @csrf
            
            <div>
                <div class="relative">
                    <input type="text" name="card_number" id="card_number" required 
                           class="peer w-full border-b-2 border-gray-200 bg-transparent py-2 px-1 text-gray-900 focus:outline-none focus:border-emerald-500 transition-colors placeholder-transparent" 
                           placeholder="Card Number"
                           oninput="formatCardNumber(this)">
                    <label for="card_number" class="absolute left-1 -top-3.5 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-2 peer-focus:-top-3.5 peer-focus:text-xs peer-focus:text-emerald-500 uppercase tracking-wider">
                        Card Number
                    </label>
                    <div class="absolute right-2 top-2 text-emerald-500">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
                    </div>
                </div>
            </div>

            <div>
                <div class="relative">
                    <input type="text" name="cardholder_name" id="cardholder_name" 
                           class="peer w-full border-b-2 border-gray-200 bg-transparent py-2 px-1 text-gray-900 focus:outline-none focus:border-emerald-500 transition-colors placeholder-transparent" 
                           placeholder="Cardholder Name"
                           oninput="document.getElementById('card-name-display').innerText = this.value.toUpperCase() || 'JOHN DOE'">
                    <label for="cardholder_name" class="absolute left-1 -top-3.5 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-2 peer-focus:-top-3.5 peer-focus:text-xs peer-focus:text-emerald-500 uppercase tracking-wider">
                        Cardholder Name
                    </label>
                </div>
            </div>

            <div class="flex space-x-4">
                <div class="w-1/3 relative">
                    <input type="text" name="exp_month" id="exp_month" required maxlength="2"
                           class="peer w-full border-b-2 border-gray-200 bg-transparent py-2 px-1 text-gray-900 focus:outline-none focus:border-emerald-500 transition-colors placeholder-transparent text-center" 
                           placeholder="MM"
                           oninput="updateExpiry()">
                    <label for="exp_month" class="absolute left-1 -top-3.5 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-2 peer-focus:-top-3.5 peer-focus:text-xs peer-focus:text-emerald-500 uppercase tracking-wider">
                        MM
                    </label>
                </div>
                <div class="w-1/3 relative">
                    <input type="text" name="exp_year" id="exp_year" required maxlength="2"
                           class="peer w-full border-b-2 border-gray-200 bg-transparent py-2 px-1 text-gray-900 focus:outline-none focus:border-emerald-500 transition-colors placeholder-transparent text-center" 
                           placeholder="YY"
                           oninput="updateExpiry()">
                    <label for="exp_year" class="absolute left-1 -top-3.5 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-2 peer-focus:-top-3.5 peer-focus:text-xs peer-focus:text-emerald-500 uppercase tracking-wider">
                        YY
                    </label>
                </div>
                <div class="w-1/3 relative">
                    <input type="text" name="cvv" id="cvv" required maxlength="4"
                           class="peer w-full border-b-2 border-gray-200 bg-transparent py-2 px-1 text-gray-900 focus:outline-none focus:border-emerald-500 transition-colors placeholder-transparent text-center" 
                           placeholder="CVV">
                    <label for="cvv" class="absolute left-1 -top-3.5 text-xs text-gray-500 transition-all peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-2 peer-focus:-top-3.5 peer-focus:text-xs peer-focus:text-emerald-500 uppercase tracking-wider">
                        CVV
                    </label>
                </div>
            </div>



            <div class="pt-6 flex space-x-4">
                <button type="submit" class="flex-1 bg-gradient-to-r from-emerald-600 to-teal-500 text-white font-bold py-3 px-4 rounded-lg shadow-lg transform transition hover:-translate-y-0.5 hover:shadow-xl focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 tracking-wider">
                    COMPLETE CHECKOUT
                </button>
                <a href="{{ route('billing_test.show', $subscription) }}" class="flex-1 bg-white text-emerald-600 border border-emerald-600 font-bold py-3 px-4 rounded-lg shadow-sm text-center transform transition hover:-translate-y-0.5 hover:shadow focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 tracking-wider">
                    RETURN TO MERCHANT
                </a>
            </div>
        </form>
    </div>
</div>

<script>
    function formatCardNumber(input) {
        let val = input.value.replace(/\D/g, '');
        if (val.length > 16) val = val.substring(0, 16);
        let formatted = val.match(/.{1,4}/g)?.join(' ') || '';
        input.value = formatted;
        document.getElementById('card-number-display').innerText = formatted || '1234 5678 9012 3456';
    }

    function updateExpiry() {
        let m = document.getElementById('exp_month').value || '12';
        let y = document.getElementById('exp_year').value || '24';
        document.getElementById('card-expiry-display').innerText = m + '/' + y;
    }
</script>
@endsection
