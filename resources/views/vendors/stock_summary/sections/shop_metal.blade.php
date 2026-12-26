@php
    $sg = $shopMetal['gold'];
    $ss = $shopMetal['silver'];
    $isZero = fn ($v) => abs((float) $v) < 0.0005;
@endphp
<section class="ss-card ss-sec-shop-metal ss-col-sm" data-section="shop_metal" aria-labelledby="ss-title-shop-metal">
    <div class="ss-card-head">
        <div class="ss-card-head-left">
            <div class="ss-sec-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M12 12l8-4.5M12 12v9M12 12L4 7.5"/>
                </svg>
            </div>
            <div>
                <h2 class="ss-sec-title" id="ss-title-shop-metal">Shop Metal Stock Total</h2>
                <p class="ss-sec-sub">Inventory + Bullion + Kaccha &mdash; <em>Udhar Data Not Included</em></p>
            </div>
        </div>
        <span class="ss-badge">Physical Stock</span>
    </div>

    <div class="ss-card-body">
        <div class="ss-table-box">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Stock</th>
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
                                <div>
                                    <div class="ss-cell-main">Shop Gold</div>
                                    <div class="ss-cell-sub">Physical Shop Gold</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-key-col ss-gold {{ $isZero($sg['fine']) ? 'is-zero' : '' }}" data-ss="shop_metal.gold.fine">{{ wt($sg['fine']) }}</td>
                        <td class="text-right ss-num ss-gold {{ $isZero($sg['net']) ? 'is-zero' : '' }}" data-ss="shop_metal.gold.net">{{ wt($sg['net']) }}</td>
                        <td class="text-right ss-num ss-gold {{ $isZero($sg['gross']) ? 'is-zero' : '' }}" data-ss="shop_metal.gold.gross">{{ wt($sg['gross']) }}</td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-silver" aria-hidden="true"></span>
                                <div>
                                    <div class="ss-cell-main">Shop Silver</div>
                                    <div class="ss-cell-sub">Physical Shop Silver</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-key-col ss-silver {{ $isZero($ss['fine']) ? 'is-zero' : '' }}" data-ss="shop_metal.silver.fine">{{ wt($ss['fine']) }}</td>
                        <td class="text-right ss-num ss-silver {{ $isZero($ss['net']) ? 'is-zero' : '' }}" data-ss="shop_metal.silver.net">{{ wt($ss['net']) }}</td>
                        <td class="text-right ss-num ss-silver {{ $isZero($ss['gross']) ? 'is-zero' : '' }}" data-ss="shop_metal.silver.gross">{{ wt($ss['gross']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="ss-card-foot">Weights in gm</div>
</section>
