@php
    $rows = $rows ?? collect();
    $actions = $actions ?? [];
    $showActions = $showActions ?? true;
    $liveFilter = $liveFilter ?? false;
@endphp

@if($rows->count())
    <div class="rb-table-container">
        <table class="rb-table js-resizable-table text-sm">
            <thead class="bg-slate-50">
                <tr>
                    @foreach(array_keys($rows->first()) as $column)
                        @continue(str_starts_with((string) $column, '__'))
                        <th data-resizable="true" class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <div class="rb-th-wrap">
                                <span>{{ $column }}</span>
                                <span class="rb-resizer" title="Resize column"></span>
                            </div>
                        </th>
                    @endforeach
                    @if($showActions)
                        <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody class="bg-white" @if($liveFilter) x-ref="tableBody" @endif>
                @foreach($rows as $row)
                    @php
                        $filterRow = collect($row)
                            ->reject(fn ($value, $key) => str_starts_with((string) $key, '__') && $key !== '__filter_meta')
                            ->all();
                        $rowActions = data_get($row, '__actions', []);
                        $viewUrl = data_get($row, '__view_url');
                        if (! $viewUrl && ! empty($rowActions)) {
                            foreach (['View Customer', 'View Subscription', 'View Invoice', 'Edit Plan'] as $preferredLabel) {
                                foreach ($rowActions as $action) {
                                    if (data_get($action, 'method', 'get') === 'get' && data_get($action, 'label') === $preferredLabel) {
                                        $viewUrl = data_get($action, 'url');
                                        break 2;
                                    }
                                }
                            }
                            if (! $viewUrl) {
                                foreach ($rowActions as $action) {
                                    if (data_get($action, 'method', 'get') === 'get' && str_starts_with((string) data_get($action, 'label', ''), 'View ')) {
                                        $viewUrl = data_get($action, 'url');
                                        break;
                                    }
                                }
                            }
                        }
                    @endphp
                    <tr
                        @class([
                            'transition-colors',
                            'hover:bg-slate-50' => ! $viewUrl,
                            'rb-table-row-link cursor-pointer hover:bg-cyan-50/60' => (bool) $viewUrl,
                        ])
                        @if($viewUrl)
                            data-href="{{ $viewUrl }}"
                            tabindex="0"
                            role="link"
                            aria-label="View record details"
                        @endif
                        @if($liveFilter)
                            data-billing-row
                            x-show="matchesRow(@js($filterRow))"
                        @endif
                    >
                        @foreach($row as $column => $value)
                            @continue(str_starts_with((string) $column, '__'))
                            <td class="max-w-64 whitespace-normal break-words px-4 py-3 text-slate-700">
                                @if(strtolower((string) $column) === 'status')
                                    <x-admin.billing.status-pill :status="$value" />
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach
                        @if($showActions)
                            <td class="whitespace-nowrap px-4 py-3" @if($viewUrl) data-ignore-row-nav @endif>
                                <div class="rb-actions">
                                    <details>
                                        <summary class="cursor-pointer list-none rounded-md bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">Actions</summary>
                                        <div class="rb-actions-menu">
                                            @if(! empty($rowActions))
                                                @foreach(array_slice($rowActions, 0, 6) as $rowAction)
                                                    @if(data_get($rowAction, 'method', 'get') === 'post')
                                                        <form action="{{ data_get($rowAction, 'url', route('admin.billing.actions.run')) }}" method="POST">
                                                            @csrf
                                                            @foreach((array) data_get($rowAction, 'payload', []) as $payloadKey => $payloadValue)
                                                                <input type="hidden" name="{{ $payloadKey }}" value="{{ $payloadValue }}">
                                                            @endforeach
                                                            <button type="submit">{{ data_get($rowAction, 'label', 'Action') }}</button>
                                                        </form>
                                                    @else
                                                        <a href="{{ data_get($rowAction, 'url', '#') }}">{{ data_get($rowAction, 'label', 'View') }}</a>
                                                    @endif
                                                @endforeach
                                            @else
                                                @foreach(array_slice($actions, 0, 4) as $action)
                                                    @if(is_array($action))
                                                        @if(($action['method'] ?? 'get') === 'post')
                                                            <form action="{{ $action['url'] ?? route('admin.billing.actions.run') }}" method="POST">
                                                                @csrf
                                                                @foreach((array) ($action['payload'] ?? []) as $payloadKey => $payloadValue)
                                                                    <input type="hidden" name="{{ $payloadKey }}" value="{{ $payloadValue }}">
                                                                @endforeach
                                                                @if(empty(($action['payload'] ?? [])['action'] ?? null))
                                                                    <input type="hidden" name="action" value="{{ $action['action'] ?? $action['label'] }}">
                                                                @endif
                                                                <button type="submit">{{ $action['label'] }}</button>
                                                            </form>
                                                        @else
                                                            <a href="{{ $action['url'] }}">{{ $action['label'] }}</a>
                                                        @endif
                                                    @else
                                                        <form action="{{ route('admin.billing.actions.run') }}" method="POST">
                                                            @csrf
                                                            <input type="hidden" name="action" value="{{ $action }}">
                                                            <button type="submit">{{ $action }}</button>
                                                        </form>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </div>
                                    </details>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="px-6 py-14 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-xl font-bold text-slate-400">0</div>
        <h4 class="mt-4 text-base font-semibold text-slate-950">{{ $emptyText ?? 'No records found.' }}</h4>
        <p class="mt-2 text-sm text-slate-500">When billing activity is available, it will be displayed here securely.</p>
    </div>
@endif
