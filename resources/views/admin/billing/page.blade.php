@extends('admin.billing.layout')

@section('title', $page['title'].' | Recurring Billing Engine')
@section('page_title', $page['title'])
@section('eyebrow', 'Universal Recurring Billing Engine')

@section('content')
<div class="w-full max-w-full space-y-5 overflow-x-hidden sm:space-y-6">
    <section class="max-w-full rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-5 lg:p-6">
        <div class="flex min-w-0 flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0 max-w-3xl">
                <p class="text-sm font-medium text-cyan-700">Billing operations</p>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-950 sm:text-2xl">{{ $page['title'] }}</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $page['description'] }}</p>
            </div>
            @if(! empty($actions))
                <div class="flex shrink-0 flex-wrap gap-2">
                    @foreach($actions as $action)
                        <form action="{{ route('admin.billing.actions.run') }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="action" value="{{ $action }}">
                            <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 sm:text-sm">{{ $action }}</button>
                        </form>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if(! empty($summaryCards))
        <section class="grid max-w-full gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($summaryCards as $card)
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <p class="text-sm font-medium text-slate-500">{{ $card[0] }}</p>
                    <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950">{{ $card[1] }}</p>
                </div>
            @endforeach
        </section>
    @endif

    @if(! empty($formSections))
        <section class="grid max-w-full gap-5 xl:grid-cols-2">
            @foreach($formSections as $section)
                <div class="min-w-0 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
                    <h3 class="text-base font-semibold text-slate-950">{{ is_array($section) ? $section[0] : 'Configuration' }}</h3>
                    <div class="mt-5 grid min-w-0 gap-4 sm:grid-cols-2">
                        @foreach((array) $section as $field)
                            @continue($loop->first && count((array) $section) > 1 && str_contains($field, ' '))
                            <label class="block min-w-0">
                                <span class="text-sm font-medium text-slate-700">{{ $field }}</span>
                                <input type="text" class="mt-1 w-full min-w-0 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 outline-none focus:border-cyan-500 focus:bg-white focus:ring-2 focus:ring-cyan-100" placeholder="Configure {{ strtolower($field) }}">
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    @if(! empty($filters))
        <section class="max-w-full rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-5">
            <div class="grid max-w-full gap-3 md:grid-cols-2 xl:grid-cols-4">
                <label class="md:col-span-2 xl:col-span-1">
                    <span class="sr-only">Search</span>
                    <input type="search" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" placeholder="{{ $filters[0] ?? 'Search records' }}">
                </label>
                @foreach(array_slice($filters, 1) as $filter)
                    <select class="min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600 outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100">
                        <option>{{ $filter }}</option>
                    </select>
                @endforeach
            </div>
        </section>
    @endif

    @if(! empty($sections))
        <section class="grid max-w-full gap-5 xl:grid-cols-2">
            @foreach($sections as $section)
                <div class="min-w-0 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
                    <div class="flex min-w-0 items-center justify-between gap-4">
                        <h3 class="min-w-0 break-words text-base font-semibold text-slate-950">{{ $section }}</h3>
                        <span class="shrink-0 rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-700">Operational</span>
                    </div>
                    <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-center text-sm text-slate-500 sm:p-8">
                        Real-time billing data will appear here as records are generated.
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    @if(isset($rows))
        <section class="max-w-full overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="text-base font-semibold text-slate-950">Records</h3>
                <p class="mt-1 text-sm text-slate-500">Showing query-safe billing data. Missing tables or empty datasets render professional empty states.</p>
            </div>
            @include('admin.billing.partials.data-table', [
                'rows' => $rows,
                'actions' => $actions,
                'showActions' => true,
                'emptyText' => $page['empty'] ?? 'No records found.',
            ])
            @if($rows->count())
                <div class="flex flex-col gap-3 border-t border-slate-200 px-6 py-4 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <span>Showing {{ $rows->count() }} records</span>
                    <div class="flex gap-2">
                        <button type="button" class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium text-slate-600">Previous</button>
                        <button type="button" class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium text-slate-600">Next</button>
                    </div>
                </div>
            @endif
        </section>
    @endif
</div>
@endsection
