@php
    $isZero = fn ($v) => abs((float) $v) < 0.005;
@endphp
<section class="ss-card ss-sec-amount ss-col-amt" data-section="amount" aria-labelledby="ss-title-amount">
    <div class="ss-card-head">
        <div class="ss-card-head-left">
            <div class="ss-sec-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21h18"/><path d="M3 10h18"/><path d="M5 6l7-3 7 3"/><path d="M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3"/>
                </svg>
            </div>
            <div>
                <h2 class="ss-sec-title" id="ss-title-amount">Amount Summary</h2>
                <p class="ss-sec-sub">Shop cash &amp; all bank account balances</p>
            </div>
        </div>
        <span class="ss-badge">Finance</span>
    </div>

    <div class="ss-card-body ss-amount-layout">
        <div class="ss-table-box ss-amount-scroll">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th class="text-right ss-key-col">Balance</th>
                        <th class="ss-edit-col"><span class="sr-only">Edit</span></th>
                    </tr>
                </thead>
                <tbody id="ssAmountBody">
                    <tr data-account-row="cash">
                        <td>
                            <div class="ss-cell-main">Shop Cash</div>
                            <div class="ss-cell-sub">In-hand</div>
                        </td>
                        <td class="text-right ss-num ss-key-col {{ $isZero($amount['shop_cash']) ? 'is-zero' : '' }}" data-ss="amount.shop_cash">{{ inr($amount['shop_cash']) }}</td>
                        <td class="ss-edit-col">
                            <button type="button"
                                    class="ss-edit-btn"
                                    data-edit-type="cash"
                                    data-edit-label="Shop Cash (₹)"
                                    data-edit-field="amount"
                                    data-edit-unit="₹"
                                    data-edit-step="0.01"
                                    data-edit-decimals="2"
                                    data-edit-value="{{ number_format((float) $amount['shop_cash'], 2, '.', '') }}"
                                    aria-label="Edit Shop Cash balance"
                                    aria-expanded="false"
                                    aria-controls="ssEditModal">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                            </button>
                        </td>
                    </tr>
                    @foreach ($amount['banks'] as $bank)
                        <tr data-account-row="bank" data-bank-id="{{ $bank['id'] }}">
                            <td>
                                <div class="ss-cell-main">{{ $bank['name'] }}</div>
                                <div class="ss-cell-sub">{{ $bank['account_no_masked'] ?: 'Bank account' }}</div>
                            </td>
                            <td class="text-right ss-num ss-key-col {{ $isZero($bank['balance']) ? 'is-zero' : '' }}" data-ss="bank.{{ $bank['id'] }}.balance">{{ inr($bank['balance']) }}</td>
                            <td class="ss-edit-col">
                                <button type="button"
                                        class="ss-edit-btn"
                                        data-edit-type="bank"
                                        data-bank-id="{{ $bank['id'] }}"
                                        data-edit-label="{{ $bank['name'] }} Balance (₹)"
                                        data-edit-field="amount"
                                        data-edit-unit="₹"
                                        data-edit-step="0.01"
                                        data-edit-decimals="2"
                                        data-edit-value="{{ number_format((float) $bank['balance'], 2, '.', '') }}"
                                        aria-label="Edit {{ $bank['name'] }} balance"
                                        aria-expanded="false"
                                        aria-controls="ssEditModal">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="ss-total-amount-box">
            <div class="ss-total-amount-label">Total Amount</div>
            <div class="ss-total-amount-val ss-num {{ $isZero($amount['total']) ? 'is-zero' : '' }}" data-ss="amount.total">{{ inr($amount['total']) }}</div>
            <div class="ss-total-amount-sub">Grand total balance &middot; auto</div>
        </div>
    </div>
</section>
