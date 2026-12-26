@php
    $ua = $udhari['amount'];
    $ug = $udhari['gold'];
    $us = $udhari['silver'];
    $signClass = fn ($v, $eps = 0.0005) => abs((float) $v) < $eps ? 'is-zero' : ((float) $v < 0 ? 'ss-neg' : 'ss-pos');
    $isZeroMoney = fn ($v) => abs((float) $v) < 0.005;
    $isZeroWt = fn ($v) => abs((float) $v) < 0.0005;
    $signedInr = fn ($v) => (float) $v > 0.004 ? '+'.inr($v) : inr($v);
@endphp
<section class="ss-card ss-sec-udhari ss-col-udh" data-section="udhari" aria-labelledby="ss-title-udhari">
    <div class="ss-card-head">
        <div class="ss-card-head-left">
            <div class="ss-sec-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                </svg>
            </div>
            <div>
                <h2 class="ss-sec-title" id="ss-title-udhari">Udhari Summary</h2>
                <p class="ss-sec-sub">Credit (Jama) &amp; Debit (Udhar) for metal &amp; cash <span class="ss-auto-tag">Auto</span></p>
            </div>
        </div>
        <span class="ss-badge">Ledger</span>
    </div>

    <div class="ss-card-body">
        <div class="ss-table-box">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th class="text-right">Out (&minus;)</th>
                        <th class="text-right">In (+)</th>
                        <th class="text-right ss-key-col">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="ss-cell-main">Amount</div>
                            <div class="ss-cell-sub">Customer Credit/Debit</div>
                        </td>
                        <td class="text-right ss-num ss-neg {{ $isZeroMoney($ua['out']) ? 'is-zero' : '' }}" data-ss="udhari.amount.out">{{ inr($ua['out']) }}</td>
                        <td class="text-right ss-num ss-pos {{ $isZeroMoney($ua['in']) ? 'is-zero' : '' }}" data-ss="udhari.amount.in">{{ inr($ua['in']) }}</td>
                        <td class="text-right ss-num ss-key-col {{ $signClass($ua['total'], 0.005) }}" data-ss="udhari.amount.total">{{ $signedInr($ua['total']) }}</td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-gold" aria-hidden="true"></span>
                                <div>
                                    <div class="ss-cell-main">Gold gm</div>
                                    <div class="ss-cell-sub">Metal Credit/Debit</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-neg {{ $isZeroWt($ug['out']) ? 'is-zero' : '' }}" data-ss="udhari.gold.out">{{ wt($ug['out']) }}</td>
                        <td class="text-right ss-num ss-pos {{ $isZeroWt($ug['in']) ? 'is-zero' : '' }}" data-ss="udhari.gold.in">{{ wt($ug['in']) }}</td>
                        <td class="text-right ss-num ss-key-col {{ $signClass($ug['total']) }}" data-ss="udhari.gold.total">{{ wt($ug['total'], true) }}</td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-silver" aria-hidden="true"></span>
                                <div>
                                    <div class="ss-cell-main">Silver gm</div>
                                    <div class="ss-cell-sub">Metal Credit/Debit</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-neg {{ $isZeroWt($us['out']) ? 'is-zero' : '' }}" data-ss="udhari.silver.out">{{ wt($us['out']) }}</td>
                        <td class="text-right ss-num ss-pos {{ $isZeroWt($us['in']) ? 'is-zero' : '' }}" data-ss="udhari.silver.in">{{ wt($us['in']) }}</td>
                        <td class="text-right ss-num ss-key-col {{ $signClass($us['total']) }}" data-ss="udhari.silver.total">{{ wt($us['total'], true) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="ss-card-foot">Total = In &minus; Out &middot; Weights in gm</div>
</section>
