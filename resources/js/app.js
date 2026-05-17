import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('billingAdminFilters', (config) => ({
    search: config.initialSearch ?? '',
    selects: { ...(config.initialSelects ?? {}) },
    filterDefs: config.filterDefs ?? [],
    visibleRowCount: 0,
    totalRowCount: config.totalRowCount ?? 0,
    init() {
        for (const def of this.filterDefs) {
            if (def.type === 'select' && this.selects[def.name] === undefined) {
                this.selects[def.name] = '';
            }
        }

        this.$nextTick(() => this.updateVisibleCount());

        this.$watch('search', () => {
            this.syncUrl();
            this.$nextTick(() => this.updateVisibleCount());
        });

        this.$watch('selects', () => {
            this.syncUrl();
            this.$nextTick(() => this.updateVisibleCount());
        }, { deep: true });
    },
    matchesRow(row) {
        const needle = this.search.trim().toLowerCase();

        if (needle !== '') {
            const haystack = Object.entries(row)
                .filter(([key]) => ! key.startsWith('__') || key === '__filter_meta')
                .flatMap(([key, value]) => {
                    if (key === '__filter_meta' && value && typeof value === 'object') {
                        return Object.values(value).map((entry) => String(entry ?? '').toLowerCase());
                    }

                    return [String(value ?? '').toLowerCase()];
                })
                .join(' ');

            if (! haystack.includes(needle)) {
                return false;
            }
        }

        for (const def of this.filterDefs) {
            if (def.type !== 'select') {
                continue;
            }

            const selected = this.selects[def.name];
            if (! selected) {
                continue;
            }

            if (! this.rowPassesFilter(row, def, selected)) {
                return false;
            }
        }

        return true;
    },
    rowPassesFilter(row, def, selected) {
        const meta = row.__filter_meta ?? {};
        const matcher = def.matcher ?? (def.column ? 'column' : 'skip');

        if (matcher === 'yes_no') {
            return String(meta[def.metaKey] ?? '') === String(selected);
        }

        if (matcher === 'date_range') {
            if (selected === 'All time') {
                return true;
            }

            const iso = meta[def.metaKey] ?? this.parseDisplayDateToIso(row['Created Date'] ?? row['Due Date'] ?? '');

            return this.dateValueInRange(iso, selected);
        }

        if (matcher === 'column' && def.column) {
            return this.filterValuesMatch(row[def.column], selected);
        }

        return true;
    },
    filterValuesMatch(cell, selected) {
        const cellStr = String(cell ?? '').trim();
        const selectedStr = String(selected ?? '').trim();

        if (cellStr === '' || selectedStr === '') {
            return cellStr === selectedStr;
        }

        return cellStr.toLowerCase() === selectedStr.toLowerCase();
    },
    parseDisplayDateToIso(display) {
        const value = String(display ?? '').trim();

        if (value === '' || value === '—') {
            return '';
        }

        if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            return value;
        }

        const parsed = Date.parse(value);

        if (Number.isNaN(parsed)) {
            return '';
        }

        return new Date(parsed).toISOString().slice(0, 10);
    },
    dateValueInRange(isoDate, range) {
        if (! range || range === 'All time') {
            return true;
        }

        if (! isoDate) {
            return false;
        }

        const date = new Date(`${isoDate}T12:00:00`);

        if (Number.isNaN(date.getTime())) {
            return false;
        }

        const today = new Date();
        today.setHours(12, 0, 0, 0);

        const start = new Date(today);

        if (range === 'Today') {
            return date.toDateString() === today.toDateString();
        }

        if (range === 'Last 7 days') {
            start.setDate(today.getDate() - 6);

            return date >= start && date <= today;
        }

        if (range === 'Last 30 days') {
            start.setDate(today.getDate() - 29);

            return date >= start && date <= today;
        }

        return true;
    },
    updateVisibleCount() {
        const body = this.$refs.tableBody;
        if (! body) {
            this.visibleRowCount = 0;
            return;
        }

        this.visibleRowCount = Array.from(body.querySelectorAll('[data-billing-row]'))
            .filter((row) => row.offsetParent !== null)
            .length;
    },
    clearFilters() {
        this.search = '';
        for (const def of this.filterDefs) {
            if (def.type === 'select') {
                this.selects[def.name] = '';
            }
        }
        this.syncUrl();
        this.$nextTick(() => this.updateVisibleCount());
    },
    syncUrl() {
        const url = new URL(window.location.href);
        const preserved = {};

        for (const key of ['view', 'customer']) {
            if (url.searchParams.has(key)) {
                preserved[key] = url.searchParams.get(key);
            }
        }

        url.search = '';

        for (const [key, value] of Object.entries(preserved)) {
            url.searchParams.set(key, value);
        }

        if (this.search.trim() !== '') {
            url.searchParams.set('search', this.search.trim());
        }

        for (const def of this.filterDefs) {
            if (def.type !== 'select') {
                continue;
            }

            const value = this.selects[def.name];
            if (value) {
                url.searchParams.set(def.name, value);
            }
        }

        window.history.replaceState({}, '', url);
    },
}));

Alpine.data('billingSubscribeForm', (config) => ({
    plans: config.plans ?? [],
    selectedId: config.selectedId,
    submitting: false,
    submitLabel: config.submitLabel ?? 'Proceed to Secure Verification',
    plan() {
        if (!this.plans.length) return null;
        return this.plans.find((p) => p.id === this.selectedId) ?? null;
    },
    fmtMoney(p) {
        if (!p) return '';
        return p.currency + ' ' + Number(p.price).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    },
}));

Alpine.start();
