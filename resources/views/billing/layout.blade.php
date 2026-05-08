<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recurring Billing Engine</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f5f7fb; color: #0f172a; }
        .topbar { background: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; }
        .brand { font-weight: 700; font-size: 18px; color: #0f172a; }
        .nav { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        .nav a { color: #1d4ed8; text-decoration: none; font-weight: 600; }
        .nav a:hover { text-decoration: underline; }
        .layout { display: grid; grid-template-columns: 240px 1fr; min-height: calc(100vh - 58px); }
        .sidebar { background: #111827; color: #e5e7eb; padding: 20px 14px; }
        .sidebar h3 { margin: 0 0 12px; font-size: 14px; text-transform: uppercase; color: #9ca3af; letter-spacing: 0.06em; }
        .sidebar a { display: block; color: #e5e7eb; text-decoration: none; padding: 8px 10px; border-radius: 6px; margin-bottom: 4px; }
        .sidebar a:hover { background: #1f2937; }
        .main-area { padding: 20px; }
        .content { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; min-height: 70vh; }
        .footer { margin-top: 14px; color: #6b7280; font-size: 13px; text-align: center; }
    </style>
</head>
<body>
    @php($isAdmin = request()->routeIs('admin.billing.*'))
    <header class="topbar">
        <div class="brand">Recurring Billing Engine</div>
        <nav class="nav">
            <a href="{{ route('billing.subscribe') }}">Subscribe</a>
            <a href="{{ route('admin.billing.dashboard') }}">Admin</a>
        </nav>
    </header>
    @if($isAdmin)
        <div class="layout">
            <aside class="sidebar">
                <h3>Billing Admin</h3>
                <a href="{{ route('admin.billing.dashboard') }}">Dashboard</a>
                <a href="{{ route('admin.billing.plans.index') }}">Plans</a>
                <a href="{{ route('admin.billing.subscriptions.index') }}">Subscriptions</a>
                <a href="{{ route('admin.billing.invoices.index') }}">Invoices</a>
                <a href="{{ route('admin.billing.payments.attempts') }}">Payment Attempts</a>
                <a href="{{ route('admin.billing.payments.failed') }}">Failed Payments</a>
                <a href="{{ route('admin.billing.payments.partial') }}">Partially Paid</a>
                <a href="{{ route('admin.billing.collections.suspended') }}">Suspended Services</a>
            </aside>
            <section class="main-area">
                <main class="content">
                    @yield('content')
                </main>
                <footer class="footer">Recurring Billing Admin Footer</footer>
            </section>
        </div>
    @else
        <section class="main-area">
            <main class="content">
                @yield('content')
            </main>
            <footer class="footer">Recurring Billing Footer</footer>
        </section>
    @endif
</body>
</html>
