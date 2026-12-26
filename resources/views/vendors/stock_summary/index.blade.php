@extends('layouts.vendors.app')

@section('title', 'All Stock Summary - Just Udhari')

@section('css')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/stock-summary.css') }}?v={{ filemtime(public_path('css/stock-summary.css')) }}">
@endsection

@section('content')
<div class="ss-page" data-view="all" id="ssPage"
     data-bullion-gold-url="{{ route('vendor.stock_summary.bullion.update', ['metal' => 'gold']) }}"
     data-bullion-silver-url="{{ route('vendor.stock_summary.bullion.update', ['metal' => 'silver']) }}"
     data-cash-url="{{ route('vendor.stock_summary.cash.update') }}"
     data-bank-url-template="{{ route('vendor.stock_summary.bank.update', ['bank' => '__BANK_ID__']) }}">

    {{-- Top Page Header --}}
    <header class="ss-header">
        <div class="ss-header-left">
            <div class="ss-header-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                    <path d="M2 17l10 5 10-5"/>
                    <path d="M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div class="ss-header-copy">
                <h1 class="ss-title">All Stock <span class="ss-title-accent">Summary</span></h1>
                <p class="ss-header-note">Editable: Bullion &amp; Amount &middot; rest auto from entries</p>
            </div>
        </div>

        <div class="ss-header-right">
            <div class="ss-seg-group" role="group" aria-label="Page mode">
                <button type="button" class="ss-seg-btn" data-mode="history" aria-pressed="false" title="Edit history (coming soon)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>
                    </svg>
                    <span>History</span>
                </button>
                <button type="button" class="ss-seg-btn" data-mode="dashboard" aria-pressed="false" title="Dashboard view (coming soon)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>
                    </svg>
                    <span>Dashboard</span>
                </button>
                <button type="button" class="ss-seg-btn is-active" data-mode="list" aria-pressed="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/>
                        <circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>
                    </svg>
                    <span>List</span>
                </button>
            </div>
            <nav class="ss-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('vendor.orders.list') }}">Home</a>
                <span class="ss-bc-sep" aria-hidden="true">&rsaquo;</span>
                <span>Stocks</span>
                <span class="ss-bc-sep" aria-hidden="true">&rsaquo;</span>
                <span class="ss-bc-current">All Stock Summary</span>
            </nav>
        </div>
    </header>

    {{-- View Switcher Bar --}}
    <div class="ss-viewbar-wrap">
        <div class="ss-viewbar" role="group" aria-label="Stock summary views">
            <div class="ss-view-pill" id="ssViewPill" aria-hidden="true"></div>
            <button type="button" class="ss-view-btn" data-target-view="metal" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>
                </svg>
                <span>Metal Stock</span>
            </button>
            <button type="button" class="ss-view-btn" data-target-view="money" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>
                </svg>
                <span>Money &amp; Ledger</span>
            </button>
            <button type="button" class="ss-view-btn" data-target-view="totals" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
                </svg>
                <span>Totals</span>
            </button>
            <button type="button" class="ss-view-btn is-active" data-target-view="all" aria-pressed="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                </svg>
                <span>All Summary</span>
            </button>
        </div>
    </div>

    {{-- Main Summary Rows --}}
    <div class="ss-board" id="ssBoard">
        {{-- Row 1: Metal stock --}}
        <div class="ss-row ss-row-metal" data-group="metal">
            <div class="ss-row-label" aria-hidden="true">Metal stock</div>
            <div class="ss-row-grid">
                @include('vendors.stock_summary.sections.inventory', ['inventory' => $summary['inventory']])
                @include('vendors.stock_summary.sections.bullion', ['bullion' => $summary['bullion']])
                @include('vendors.stock_summary.sections.kaccha', ['kaccha' => $summary['kaccha']])
            </div>
        </div>

        {{-- Row 2: Money & ledger --}}
        <div class="ss-row ss-row-money" data-group="money">
            <div class="ss-row-label" aria-hidden="true">Money &amp; ledger</div>
            <div class="ss-row-grid">
                @include('vendors.stock_summary.sections.udhari', ['udhari' => $summary['udhari']])
                @include('vendors.stock_summary.sections.girvi', ['girvi' => $summary['girvi']])
                @include('vendors.stock_summary.sections.amount', ['amount' => $summary['amount']])
            </div>
        </div>

        {{-- Row 3: Totals --}}
        <div class="ss-row ss-row-totals" data-group="totals">
            <div class="ss-row-label" aria-hidden="true">Totals</div>
            <div class="ss-row-grid">
                @include('vendors.stock_summary.sections.shop_metal', ['shopMetal' => $summary['shop_metal']])
                @include('vendors.stock_summary.sections.grand_total', ['grandTotal' => $summary['grand_total']])
            </div>
        </div>
    </div>

    {{-- Reusable Edit Modal (Bullion, Cash, Bank) --}}
    @include('vendors.stock_summary.partials.edit_modal')

    {{-- Local Toast Fallback --}}
    <div class="ss-toast-wrap" id="ssToastWrap" aria-live="polite" aria-atomic="true"></div>
</div>
@endsection

@section('javascript')
    <script>
        window.__SS_INITIAL_SUMMARY__ = @json($summary);
    </script>
    <script src="{{ asset('js/stock-summary.js') }}?v={{ filemtime(public_path('js/stock-summary.js')) }}" defer></script>
@endsection
