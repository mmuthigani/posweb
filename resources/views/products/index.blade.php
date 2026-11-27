@extends('layouts.app')
@section('title', 'Products')
@section('content')
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div class="flex items-start gap-3">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-[#01553d] ring-1 ring-emerald-900/5">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8-4 8 4v10l-8 4-8-4V7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 4 8-4M12 21V11m-4-6 8 4"/></svg>
            </span>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#01553d]">Catalog</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Products</h1>
                <p class="mt-1 text-sm text-slate-500">Browse products received from your desktop POS.</p>
            </div>
        </div>
        <a href="{{ route('sync.index', ['entity_type' => 'product']) }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50/50 hover:text-[#01553d] focus:outline-none focus:ring-4 focus:ring-emerald-900/10">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 0 1 13.66-5.66L20 8.67M20 4v4.67h-4.67M20 12a8 8 0 0 1-13.66 5.66L4 15.33M4 20v-4.67h4.67"/></svg>
            Product sync history
        </a>
    </div>
    <form method="GET" role="search" class="mb-6 flex max-w-2xl gap-2 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm shadow-slate-900/[0.03] focus-within:border-emerald-300 focus-within:ring-4 focus-within:ring-emerald-900/5">
        <label for="product-search" class="sr-only">Search products</label>
        <span class="flex items-center pl-2 text-slate-400" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10.8" cy="10.8" r="6.8"/><path stroke-linecap="round" d="m16 16 4.5 4.5"/></svg>
        </span>
        <input id="product-search" name="q" value="{{ request('q') }}" placeholder="Search by name, SKU or barcode" class="min-w-0 flex-1 border-0 bg-transparent px-1 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-0">
        <button class="min-h-11 rounded-xl bg-[#01553d] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#064832] focus:outline-none focus:ring-4 focus:ring-emerald-900/15">Search</button>
    </form>
    <section aria-label="Product catalog">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-slate-500">
                @if($products->total())
                    Showing <span class="font-semibold text-slate-800">{{ $products->firstItem() }}–{{ $products->lastItem() }}</span> of <span class="font-semibold text-slate-800">{{ $products->total() }}</span> products
                @else
                    <span class="font-semibold text-slate-800">0</span> products
                @endif
            </p>
            <p class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                Synced catalog · View only
            </p>
        </div>
        @if($products->count())
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6">
                @foreach($products as $product)
                    <a href="{{ route('products.show', $product) }}" class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/[0.03] transition duration-200 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg hover:shadow-slate-900/[0.07] focus:outline-none focus:ring-4 focus:ring-emerald-900/10">
                        <div class="relative aspect-[16/9] overflow-hidden bg-gradient-to-br from-slate-50 via-white to-emerald-50/60">
                            @if($product->image_data_uri)
                                <img src="{{ $product->image_data_uri }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-contain p-3 transition duration-300 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full items-center justify-center">
                                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/80 text-emerald-900/25 shadow-sm ring-1 ring-slate-900/5">
                                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true"><path d="M5 7.5A2.5 2.5 0 0 1 7.5 5h9A2.5 2.5 0 0 1 19 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-9A2.5 2.5 0 0 1 5 16.5v-9Z"/><circle cx="9" cy="9" r="1.5"/><path d="m19 15-4-4-8 8"/></svg>
                                    </span>
                                </div>
                            @endif
                            <span class="absolute left-2 top-2 rounded-md border border-white/80 bg-white/90 px-1.5 py-0.5 text-[9px] font-semibold uppercase tracking-wide text-slate-500 shadow-sm backdrop-blur">ID {{ $product->desktop_product_id }}</span>
                            @if($product->stock_quantity !== null)
                                @php
                                    $stockQuantity = rtrim(rtrim(number_format((float) $product->stock_quantity, 3, '.', ','), '0'), '.');
                                @endphp
                                <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-full border border-white/20 px-2 py-0.5 text-[10px] font-semibold shadow-sm {{ (float) $product->stock_quantity > 0 ? 'bg-emerald-800/90 text-white' : 'bg-slate-800/90 text-white' }}">
                                    <span class="h-1 w-1 rounded-full {{ (float) $product->stock_quantity > 0 ? 'bg-emerald-300' : 'bg-slate-300' }}"></span>
                                    {{ $stockQuantity }} in stock
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-2.5">
                            <h2 class="line-clamp-2 min-h-8 text-[13px] font-semibold leading-4 text-slate-800 transition-colors group-hover:text-[#01553d]">{{ $product->name }}</h2>
                            <p class="mt-0.5 truncate text-[10px] text-slate-500">{{ $product->sku ? 'SKU '.$product->sku : ($product->barcode ? 'Barcode '.$product->barcode : ($product->terminal?->terminal_name ?: 'Product')) }}</p>
                            <div class="mt-2.5 flex items-center justify-between gap-1.5 border-t border-slate-100 pt-2">
                                <span class="min-w-0 truncate text-xs font-bold tracking-tight text-[#01553d]">{{ $product->unit_price === null ? 'Price unavailable' : auth()->user()->business->currency.' '.number_format((float) $product->unit_price, 2) }}</span>
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-50 text-[11px] font-semibold text-slate-400 transition-colors group-hover:bg-emerald-50 group-hover:text-[#01553d]" aria-hidden="true">→</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-16 text-center">
                <p class="font-medium text-slate-700">No synchronized products yet</p>
                <p class="mt-1 text-sm text-slate-400">Products appear when your desktop POS sends product sync payloads.</p>
            </div>
        @endif
        <div class="mt-5 max-w-full overflow-x-auto rounded-2xl border border-slate-100 bg-white px-4 py-4 sm:px-5">{{ $products->links() }}</div>
    </section>
@endsection
