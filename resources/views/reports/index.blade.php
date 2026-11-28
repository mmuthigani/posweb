@extends('layouts.app')
@section('title', ucfirst($type).' reports')
@section('content')
    @php
        $currency = auth()->user()->business->currency;
        $reportDetails = [
            'daily' => ['title' => 'Daily sales', 'description' => 'See how sales and payments change from day to day.', 'measure' => 'transactions'],
            'weekly' => ['title' => 'Weekly sales', 'description' => 'Compare your sales performance week by week.', 'measure' => 'transactions'],
            'monthly' => ['title' => 'Monthly sales', 'description' => 'Track your longer-term sales momentum month by month.', 'measure' => 'transactions'],
            'cashiers' => ['title' => 'Cashier performance', 'description' => 'Find out who is serving customers and generating the most sales.', 'measure' => 'transactions'],
            'products' => ['title' => 'Product performance', 'description' => 'See which products are selling most and how much they earn.', 'measure' => 'units sold'],
            'payments' => ['title' => 'Payment methods', 'description' => 'Understand how customers are paying for their purchases.', 'measure' => 'transactions'],
            'terminals' => ['title' => 'Terminal performance', 'description' => 'Compare sales activity across your POS terminals.', 'measure' => 'transactions'],
        ];
        $reportNavigation = [
            'daily' => ['Daily', 'One day at a time'],
            'weekly' => ['Weekly', 'Week-by-week trend'],
            'monthly' => ['Monthly', 'Month-by-month trend'],
            'cashiers' => ['Cashiers', 'Sales by team member'],
            'products' => ['Products', 'Best-selling items'],
            'payments' => ['Payments', 'How customers paid'],
            'terminals' => ['Terminals', 'Sales by POS device'],
        ];
        $isPeriodReport = in_array($type, ['daily', 'weekly', 'monthly'], true);
        $isProductReport = $type === 'products';
        $totalSales = (float) $rows->sum(fn ($row) => (float) data_get($row, 'sales', 0));
        $totalMeasure = (float) $rows->sum(fn ($row) => (float) data_get($row, $isProductReport ? 'units_sold' : 'transactions', 0));
        $topRow = $rows->sortByDesc(fn ($row) => (float) data_get($row, 'sales', 0))->first();
        $topRowLabel = $topRow
            ? data_get($topRow, match ($type) {
                'daily', 'weekly', 'monthly' => 'period',
                'cashiers' => 'cashier_name',
                'products' => 'product_name',
                'payments' => 'payment_method',
                'terminals' => 'terminal_name',
            }, '—')
            : null;
        $chartRows = $isPeriodReport
            ? $rows->take(-8)
            : $rows->sortByDesc(fn ($row) => (float) data_get($row, 'sales', 0))->take(6);
        $chartMaximum = max(1, (float) $chartRows->max(fn ($row) => (float) data_get($row, 'sales', 0)));
        $columns = match($type) {
            'daily', 'weekly', 'monthly' => [['period', 'Period'], ['transactions', 'Transactions'], ['sales', 'Sales'], ['received', 'Received'], ['change_given', 'Change']],
            'cashiers' => [['cashier_name', 'Cashier'], ['cashier_id', 'Cashier ID'], ['transactions', 'Transactions'], ['sales', 'Sales'], ['average_sale', 'Average sale']],
            'products' => [['product_name', 'Product'], ['product_id', 'Product ID'], ['units_sold', 'Units sold'], ['sales', 'Sales']],
            'payments' => [['payment_method', 'Payment method'], ['transactions', 'Transactions'], ['sales', 'Sales']],
            'terminals' => [['terminal_name', 'Terminal'], ['machine_id', 'Machine ID'], ['transactions', 'Transactions'], ['sales', 'Sales']],
        };
        $numericColumns = ['sales', 'received', 'change_given', 'average_sale', 'units_sold', 'transactions'];
        $moneyColumns = ['sales', 'received', 'change_given', 'average_sale'];
    @endphp

    <div id="dashboard-content" class="space-y-6">
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#01553d] via-[#046a4c] to-[#0a2a1d] p-6 text-white shadow-lg shadow-emerald-950/10 sm:p-8">
            <div class="pointer-events-none absolute -right-12 -top-20 h-64 w-64 rounded-full bg-[#79c143]/20 blur-3xl"></div>
            <div class="pointer-events-none absolute bottom-0 right-1/4 h-32 w-32 rounded-full bg-white/5 blur-2xl"></div>
            <div class="relative flex flex-wrap items-end justify-between gap-5">
                <div class="max-w-2xl">
                    <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-100/75">
                        <span class="h-2 w-2 rounded-full bg-[#79c143]"></span>
                        Business insights
                    </p>
                    <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Reports</h1>
                    <p class="mt-2 text-sm leading-6 text-emerald-50/80 sm:text-base">{{ $reportDetails[$type]['description'] }}</p>
                </div>
                <a href="{{ route('reports.export', ['type' => $type] + request()->query()) }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-[#01553d] shadow-sm transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/70 focus:ring-offset-2 focus:ring-offset-[#01553d]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v4h14v-4"/></svg>
                    Export CSV
                </a>
            </div>
        </section>

        <nav aria-label="Choose a report" class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-7">
            @foreach($reportNavigation as $reportType => [$label, $hint])
                <a href="{{ route('reports.index', ['type' => $reportType, 'from' => $from, 'to' => $to]) }}"
                   @if($type === $reportType) aria-current="page" @endif
                   class="group rounded-2xl border p-4 transition duration-150 hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-[#01553d]/30 {{ $type === $reportType ? 'border-[#01553d] bg-[#01553d] text-white shadow-md shadow-emerald-900/10' : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-200' }}">
                    <span class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold">{{ $label }}</span>
                        @if($type === $reportType)
                            <span class="rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-50">Viewing</span>
                        @else
                            <svg class="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-[#01553d]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        @endif
                    </span>
                    <span class="mt-1.5 block text-xs leading-5 {{ $type === $reportType ? 'text-emerald-50/75' : 'text-slate-500' }}">{{ $hint }}</span>
                </a>
            @endforeach
        </nav>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-slate-900">Choose a date range</h2>
                    <p class="mt-1 text-sm text-slate-500">The summary and table below update to match these dates.</p>
                </div>
                <div class="flex flex-wrap gap-2" aria-label="Quick date ranges">
                    <button type="button" data-report-range="7" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-[#01553d]">Last 7 days</button>
                    <button type="button" data-report-range="30" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-[#01553d]">Last 30 days</button>
                    <button type="button" data-report-range="month" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-[#01553d]">This month</button>
                </div>
            </div>
            <form id="report-date-form" method="GET" action="{{ route('reports.index', ['type' => $type]) }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[155px] flex-1 sm:flex-none">
                    <label for="report-from" class="mb-1.5 block text-xs font-semibold text-slate-600">From</label>
                    <input id="report-from" type="date" name="from" value="{{ $from }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#01553d] focus:ring-2 focus:ring-[#01553d]/10">
                </div>
                <div class="min-w-[155px] flex-1 sm:flex-none">
                    <label for="report-to" class="mb-1.5 block text-xs font-semibold text-slate-600">To</label>
                    <input id="report-to" type="date" name="to" value="{{ $to }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#01553d] focus:ring-2 focus:ring-[#01553d]/10">
                </div>
                <button class="rounded-xl bg-[#01553d] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#014532] focus:outline-none focus:ring-2 focus:ring-[#01553d]/30 focus:ring-offset-2">Apply dates</button>
                <span class="ml-auto self-center text-xs text-slate-400">Showing {{ \Carbon\Carbon::parse($from)->format('M j, Y') }} – {{ \Carbon\Carbon::parse($to)->format('M j, Y') }}</span>
            </form>
        </section>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Report summary">
            <article class="rounded-2xl bg-[#01553d] p-5 text-white shadow-sm">
                <p class="text-sm font-medium text-emerald-50/75">Total sales</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight">{{ $currency }} {{ number_format($totalSales, 2) }}</p>
                <p class="mt-1 text-xs text-emerald-50/65">For the selected period</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">{{ ucfirst($reportDetails[$type]['measure']) }}</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">{{ number_format($totalMeasure) }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $isProductReport ? 'Across the products listed' : 'Across the report period' }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">{{ $isPeriodReport ? 'Strongest period' : 'Top by sales' }}</p>
                <p class="mt-3 truncate text-lg font-semibold text-slate-900" title="{{ $topRowLabel ?? 'No sales yet' }}">{{ $topRowLabel ?? 'No sales yet' }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $topRow ? $currency.' '.number_format((float) data_get($topRow, 'sales', 0), 2).' in sales' : 'No sales recorded in this range' }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Report entries</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">{{ number_format($rows->count()) }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $isPeriodReport ? 'Days or weeks with sales' : 'Items included in this report' }}</p>
            </article>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ $isPeriodReport ? 'Sales over time' : 'Sales leaders' }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        @if($isPeriodReport)
                            Each bar is the sales total for that {{ $type === 'daily' ? 'day' : ($type === 'weekly' ? 'week' : 'month') }}.
                        @else
                            The highest-earning {{ $type === 'cashiers' ? 'cashiers' : ($type === 'products' ? 'products' : ($type === 'payments' ? 'payment methods' : 'terminals')) }} are shown first.
                        @endif
                    </p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800"><span class="h-2 w-2 rounded-full bg-[#01553d]"></span>Sales</span>
            </div>
            @if($chartRows->isNotEmpty())
                @if($isPeriodReport)
                    <div class="mt-6 overflow-x-auto pb-2">
                        <div class="flex h-48 min-w-max items-end gap-3 border-b border-slate-100 px-2 sm:gap-5">
                            @foreach($chartRows as $chartRow)
                                @php
                                    $barValue = (float) data_get($chartRow, 'sales', 0);
                                    $barHeight = $barValue > 0 ? max(5, ($barValue / $chartMaximum) * 100) : 3;
                                    $barLabel = (string) data_get($chartRow, 'period');
                                @endphp
                                <div class="group flex h-full w-16 shrink-0 flex-col items-center justify-end gap-2 sm:w-20" title="{{ $barLabel }}: {{ $currency }} {{ number_format($barValue, 2) }}">
                                    <span class="text-[10px] font-medium text-slate-500">{{ $currency }} {{ number_format($barValue, 0) }}</span>
                                    <div class="flex h-28 w-full items-end rounded-t-lg bg-slate-50">
                                        <span class="w-full rounded-t-lg bg-gradient-to-t from-[#01553d] to-[#79c143] transition-all duration-300" style="height: {{ $barHeight }}%" aria-label="{{ $barLabel }}: {{ $currency }} {{ number_format($barValue, 2) }}"></span>
                                    </div>
                                    <span class="max-w-full truncate text-[10px] font-medium text-slate-500">{{ $barLabel }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="mt-6 space-y-4">
                        @foreach($chartRows as $chartRow)
                            @php
                                $barValue = (float) data_get($chartRow, 'sales', 0);
                                $barWidth = $barValue > 0 ? max(2, ($barValue / $chartMaximum) * 100) : 0;
                                $barName = (string) data_get($chartRow, match ($type) {
                                    'cashiers' => 'cashier_name',
                                    'products' => 'product_name',
                                    'payments' => 'payment_method',
                                    'terminals' => 'terminal_name',
                                }, '—');
                            @endphp
                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2">
                                <span class="truncate text-sm font-medium text-slate-700" title="{{ $barName }}">{{ $barName }}</span>
                                <span class="text-right text-sm font-semibold tabular-nums text-slate-800">{{ $currency }} {{ number_format($barValue, 2) }}</span>
                                <div class="col-span-2 h-2.5 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-[#01553d] transition-all duration-300" style="width: {{ $barWidth }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="mt-6 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-10 text-center">
                    <p class="font-medium text-slate-700">Nothing to chart yet</p>
                    <p class="mt-1 text-sm text-slate-500">Sales will appear here when transactions are recorded in this date range.</p>
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 px-5 py-5">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ $reportDetails[$type]['title'] }} details</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $rows->count() }} entries · {{ \Carbon\Carbon::parse($from)->format('M j, Y') }} – {{ \Carbon\Carbon::parse($to)->format('M j, Y') }}</p>
                </div>
                <label class="relative block w-full sm:w-64">
                    <span class="sr-only">Search this report</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
                    <input id="report-search" type="search" placeholder="Search this report…" class="w-full rounded-xl border border-slate-200 py-2.5 pl-9 pr-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#01553d] focus:ring-2 focus:ring-[#01553d]/10">
                </label>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 px-5 py-3 text-xs text-slate-500">
                <p>Tip: select a column heading to sort. Search filters the visible rows.</p>
                <p><span id="report-visible-count">{{ $rows->count() }}</span> of {{ $rows->count() }} entries shown</p>
            </div>
            <div class="overflow-x-auto p-3 sm:p-4">
                <table id="report-table" class="responsive-card-table w-full min-w-[650px] text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            @foreach($columns as [$key, $label])
                                <th scope="col" aria-sort="none" class="px-4 py-3 font-semibold {{ in_array($key, $numericColumns, true) ? 'text-right' : '' }}">
                                    <button type="button" data-sort-key="{{ $key }}" data-sort-numeric="{{ in_array($key, $numericColumns, true) ? 'true' : 'false' }}" class="inline-flex items-center gap-1.5 rounded px-1 py-1 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#01553d]/20">
                                        {{ $label }}<span aria-hidden="true" class="text-slate-300">↕</span>
                                    </button>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rows as $row)
                            <tr data-report-row class="transition hover:bg-slate-50/70">
                                @foreach($columns as [$key, $label])
                                    @php($value = data_get($row, $key))
                                    <td data-label="{{ $label }}" data-sort-value="{{ is_numeric($value) ? $value : (string) $value }}" class="px-4 py-4 {{ in_array($key, $numericColumns, true) ? 'text-right tabular-nums' : '' }} {{ in_array($key, ['sales', 'average_sale'], true) ? 'font-semibold text-slate-800' : 'text-slate-600' }}">
                                        @if(in_array($key, $moneyColumns, true))
                                            {{ $currency }} {{ number_format((float) $value, 2) }}
                                        @elseif(is_numeric($value) && in_array($key, ['transactions', 'units_sold'], true))
                                            {{ number_format((float) $value) }}
                                        @else
                                            {{ $value ?: '—' }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr class="responsive-table-empty"><td colspan="{{ count($columns) }}" class="px-5 py-16 text-center text-sm text-slate-500">No report data found for these dates. Try a wider date range.</td></tr>
                        @endforelse
                        <tr id="report-no-match" class="hidden"><td colspan="{{ count($columns) }}" class="px-5 py-12 text-center text-sm text-slate-500">No entries match your search. Try another word.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        (() => {
            const dateForm = document.getElementById('report-date-form');
            const fromInput = document.getElementById('report-from');
            const toInput = document.getElementById('report-to');

            const localDateValue = (date) => {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };

            document.querySelectorAll('[data-report-range]').forEach((button) => {
                button.addEventListener('click', () => {
                    const today = new Date();
                    const range = button.dataset.reportRange;
                    const start = new Date(today);

                    if (range === 'month') {
                        start.setDate(1);
                    } else {
                        start.setDate(today.getDate() - Number(range) + 1);
                    }

                    fromInput.value = localDateValue(start);
                    toInput.value = localDateValue(today);
                    dateForm.requestSubmit();
                });
            });

            const table = document.getElementById('report-table');
            const search = document.getElementById('report-search');
            const visibleCount = document.getElementById('report-visible-count');
            const noMatchRow = document.getElementById('report-no-match');

            if (!table || !search) return;

            const reportRows = () => Array.from(table.querySelectorAll('tbody tr[data-report-row]'));

            search.addEventListener('input', () => {
                const query = search.value.trim().toLocaleLowerCase();
                let visible = 0;

                reportRows().forEach((row) => {
                    const matches = row.textContent.toLocaleLowerCase().includes(query);
                    row.classList.toggle('hidden', !matches);
                    if (matches) visible += 1;
                });

                visibleCount.textContent = String(visible);
                noMatchRow?.classList.toggle('hidden', visible > 0 || reportRows().length === 0);
            });

            table.querySelectorAll('[data-sort-key]').forEach((button) => {
                button.addEventListener('click', () => {
                    const heading = button.closest('th');
                    const ascending = heading.getAttribute('aria-sort') !== 'ascending';
                    const numeric = button.dataset.sortNumeric === 'true';
                    const cellIndex = Array.from(heading.parentElement.children).indexOf(heading);
                    const body = table.querySelector('tbody');
                    const rows = reportRows();

                    rows.sort((a, b) => {
                        const first = a.children[cellIndex].dataset.sortValue || '';
                        const second = b.children[cellIndex].dataset.sortValue || '';
                        const comparison = numeric
                            ? Number(first) - Number(second)
                            : first.localeCompare(second, undefined, { numeric: true, sensitivity: 'base' });
                        return ascending ? comparison : -comparison;
                    }).forEach((row) => body.appendChild(row));

                    table.querySelectorAll('thead th').forEach((th) => th.setAttribute('aria-sort', 'none'));
                    heading.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
                    button.querySelector('span').textContent = ascending ? '↑' : '↓';
                    table.querySelectorAll('[data-sort-key]').forEach((otherButton) => {
                        if (otherButton !== button) otherButton.querySelector('span').textContent = '↕';
                    });
                });
            });
        })();
    </script>
@endsection
