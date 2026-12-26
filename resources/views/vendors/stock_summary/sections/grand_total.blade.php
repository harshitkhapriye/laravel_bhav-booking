@php
    $gg = $grandTotal['metals']['gold'];
    $gs = $grandTotal['metals']['silver'];
    $isZeroWt = fn ($v) => abs((float) $v) < 0.0005;
    $isZeroMoney = fn ($v) => abs((float) $v) < 0.005;
    $signMoney = fn ($v) => abs((float) $v) < 0.005 ? 'is-zero' : ((float) $v < 0 ? 'ss-neg' : '');
@endphp
<section class="ss-card ss-sec-grand ss-col-gt" data-section="grand_total" aria-labelledby="ss-title-grand">
    <div class="ss-card-head">
        <div class="ss-card-head-left">
            <div class="ss-sec-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
            </div>
            <div>
                <h2 class="ss-sec-title" id="ss-title-grand">Grand Total Stock Overview</h2>
                <p class="ss-sec-sub">Consolidated business assets across Inventory, Bullion, Kaccha, Girvi, Udhar &amp; Cash</p>
            </div>
        </div>
        <span class="ss-badge">360&deg; Overview</span>
    </div>

    <div class="ss-card-body ss-gt-grid">
        {{-- Box 1: Metals --}}
        <div class="ss-table-box">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Metal (gm)</th>
                        <th class="text-right ss-key-col">Fine</th>
                        <th class="text-right">Net</th>
                        <th class="text-right">Gross</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-gold" aria-hidden="true"></span>
                                <span class="ss-cell-main">Total Gold</span>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-key-col ss-gold {{ $isZeroWt($gg['fine']) ? 'is-zero' : '' }}" data-ss="grand_total.metals.gold.fine">{{ wt($gg['fine']) }}</td>
                        <td class="text-right ss-num ss-gold {{ $isZeroWt($gg['net']) ? 'is-zero' : '' }}" data-ss="grand_total.metals.gold.net">{{ wt($gg['net']) }}</td>
                        <td class="text-right ss-num ss-gold {{ $isZeroWt($gg['gross']) ? 'is-zero' : '' }}" data-ss="grand_total.metals.gold.gross">{{ wt($gg['gross']) }}</td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-silver" aria-hidden="true"></span>
                                <span class="ss-cell-main">Total Silver</span>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-key-col ss-silver {{ $isZeroWt($gs['fine']) ? 'is-zero' : '' }}" data-ss="grand_total.metals.silver.fine">{{ wt($gs['fine']) }}</td>
                        <td class="text-right ss-num ss-silver {{ $isZeroWt($gs['net']) ? 'is-zero' : '' }}" data-ss="grand_total.metals.silver.net">{{ wt($gs['net']) }}</td>
                        <td class="text-right ss-num ss-silver {{ $isZeroWt($gs['gross']) ? 'is-zero' : '' }}" data-ss="grand_total.metals.silver.gross">{{ wt($gs['gross']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Box 2: Stone & Artificial --}}
        <div class="ss-table-box ss-box-flex-col">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Stone &amp; Artificial</th>
                        <th class="text-right ss-key-col">Pcs</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="ss-cell-main">Stone</td>
                        <td class="text-right ss-num ss-key-col {{ (int) $grandTotal['stone_pcs'] === 0 ? 'is-zero' : '' }}" data-ss="grand_total.stone_pcs">{{ (int) $grandTotal['stone_pcs'] }}</td>
                    </tr>
                    <tr>
                        <td class="ss-cell-main">Artificial</td>
                        <td class="text-right ss-num ss-key-col {{ (int) $grandTotal['artificial_pcs'] === 0 ? 'is-zero' : '' }}" data-ss="grand_total.artificial_pcs">{{ (int) $grandTotal['artificial_pcs'] }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td class="ss-foot-label">Total Items</td>
                        <td class="text-right ss-num ss-foot-val {{ (int) $grandTotal['total_items'] === 0 ? 'is-zero' : '' }}" data-ss="grand_total.total_items">{{ (int) $grandTotal['total_items'] }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Box 3: Cash & Liquid --}}
        <div class="ss-table-box ss-box-flex-col">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Cash &amp; Liquid</th>
                        <th class="text-right ss-key-col">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="ss-cell-main">Cash</td>
                        <td class="text-right ss-num ss-key-col {{ $isZeroMoney($grandTotal['cash']) ? 'is-zero' : '' }}" data-ss="grand_total.cash">{{ inr($grandTotal['cash']) }}</td>
                    </tr>
                    <tr>
                        <td class="ss-cell-main">Bank</td>
                        <td class="text-right ss-num ss-key-col {{ $isZeroMoney($grandTotal['bank']) ? 'is-zero' : '' }}" data-ss="grand_total.bank">{{ inr($grandTotal['bank']) }}</td>
                    </tr>
                    <tr>
                        <td class="ss-cell-main">Udhar</td>
                        <td class="text-right ss-num ss-key-col {{ $signMoney($grandTotal['udhar']) }}" data-ss="grand_total.udhar">{{ inr($grandTotal['udhar']) }}</td>
                    </tr>
                    <tr>
                        <td class="ss-cell-main">Girvi</td>
                        <td class="text-right ss-num ss-key-col {{ $isZeroMoney($grandTotal['girvi']) ? 'is-zero' : '' }}" data-ss="grand_total.girvi">{{ inr($grandTotal['girvi']) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="ss-liquidity-row">
                        <td class="ss-foot-label">Liquidity</td>
                        <td class="text-right ss-num ss-foot-val ss-pos {{ $isZeroMoney($grandTotal['liquidity']) ? 'is-zero' : '' }}" data-ss="grand_total.liquidity">{{ inr($grandTotal['liquidity']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>
