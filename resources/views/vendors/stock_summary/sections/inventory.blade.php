@php
    $g = $inventory['gold'];
    $s = $inventory['silver'];
    $art = $inventory['artificial'];
    $stn = $inventory['stone'];
    $fra = $inventory['franchise'];
    $isZero = fn ($v) => abs((float) $v) < 0.0005;
@endphp
<section class="ss-card ss-sec-inventory ss-col-inv" data-section="inventory" aria-labelledby="ss-title-inventory">
    <div class="ss-card-head">
        <div class="ss-card-head-left">
            <div class="ss-sec-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 3h12l4 6-10 13L2 9z"/><path d="M2 9h20"/>
                </svg>
            </div>
            <div>
                <h2 class="ss-sec-title" id="ss-title-inventory">Inventory Stock</h2>
                <p class="ss-sec-sub">Current jewelry &amp; goods in stock <span class="ss-auto-tag">Auto</span></p>
            </div>
        </div>
        <span class="ss-badge">Active</span>
    </div>

    <div class="ss-card-body ss-inv-tables">
        <div class="ss-table-box">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Metal</th>
                        <th class="text-right">Gross</th>
                        <th class="text-right">Net</th>
                        <th class="text-right ss-key-col">Fine</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-gold" aria-hidden="true"></span>
                                <div>
                                    <div class="ss-cell-main">Gold</div>
                                    <div class="ss-cell-sub">Jewelry Inventory</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-gold {{ $isZero($g['gross']) ? 'is-zero' : '' }}" data-ss="inventory.gold.gross">{{ wt($g['gross']) }}</td>
                        <td class="text-right ss-num ss-gold {{ $isZero($g['net']) ? 'is-zero' : '' }}" data-ss="inventory.gold.net">{{ wt($g['net']) }}</td>
                        <td class="text-right ss-num ss-key-col ss-gold {{ $isZero($g['fine']) ? 'is-zero' : '' }}" data-ss="inventory.gold.fine">{{ wt($g['fine']) }}</td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-silver" aria-hidden="true"></span>
                                <div>
                                    <div class="ss-cell-main">Silver</div>
                                    <div class="ss-cell-sub">Silver Collection</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-silver {{ $isZero($s['gross']) ? 'is-zero' : '' }}" data-ss="inventory.silver.gross">{{ wt($s['gross']) }}</td>
                        <td class="text-right ss-num ss-silver {{ $isZero($s['net']) ? 'is-zero' : '' }}" data-ss="inventory.silver.net">{{ wt($s['net']) }}</td>
                        <td class="text-right ss-num ss-key-col ss-silver {{ $isZero($s['fine']) ? 'is-zero' : '' }}" data-ss="inventory.silver.fine">{{ wt($s['fine']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="ss-table-box">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Other</th>
                        <th class="text-right">Items</th>
                        <th class="text-right">Net</th>
                        <th class="text-right ss-key-col">Cost</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="ss-cell-main">Artificial</div>
                            <div class="ss-cell-sub">Stone &amp; Accents</div>
                        </td>
                        <td class="text-right ss-num {{ (int) $art['items'] === 0 ? 'is-zero' : '' }}" data-ss="inventory.artificial.items">{{ (int) $art['items'] }}</td>
                        <td class="text-right ss-num is-zero">&mdash;</td>
                        <td class="text-right ss-num ss-key-col {{ $isZero($art['cost']) ? 'is-zero' : '' }}" data-ss="inventory.artificial.cost">{{ inr($art['cost']) }}</td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ss-cell-main">Stone</div>
                            <div class="ss-cell-sub">Loose Gemstones</div>
                        </td>
                        <td class="text-right ss-num {{ (int) $stn['items'] === 0 ? 'is-zero' : '' }}" data-ss="inventory.stone.items">{{ (int) $stn['items'] }}</td>
                        <td class="text-right ss-num {{ $isZero($stn['net']) ? 'is-zero' : '' }}" data-ss="inventory.stone.net">{{ wt($stn['net']) }}</td>
                        <td class="text-right ss-num ss-key-col {{ $isZero($stn['cost']) ? 'is-zero' : '' }}" data-ss="inventory.stone.cost">{{ inr($stn['cost']) }}</td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ss-cell-main">Franchise</div>
                            <div class="ss-cell-sub">Brand Partners</div>
                        </td>
                        <td class="text-right ss-num {{ (int) $fra['items'] === 0 ? 'is-zero' : '' }}" data-ss="inventory.franchise.items">{{ (int) $fra['items'] }}</td>
                        <td class="text-right ss-num {{ $isZero($fra['net']) ? 'is-zero' : '' }}" data-ss="inventory.franchise.net">{{ wt($fra['net']) }}</td>
                        <td class="text-right ss-num ss-key-col {{ $isZero($fra['cost']) ? 'is-zero' : '' }}" data-ss="inventory.franchise.cost">{{ inr($fra['cost']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="ss-card-foot">Weights in gm</div>
</section>
