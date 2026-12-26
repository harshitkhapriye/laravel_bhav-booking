@php
    $kg = $kaccha['gold'];
    $ks = $kaccha['silver'];
    $isZero = fn ($v) => abs((float) $v) < 0.0005;
@endphp
<section class="ss-card ss-sec-kaccha ss-col-kac" data-section="kaccha" aria-labelledby="ss-title-kaccha">
    <div class="ss-card-head">
        <div class="ss-card-head-left">
            <div class="ss-sec-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                </svg>
            </div>
            <div>
                <h2 class="ss-sec-title" id="ss-title-kaccha">Kaccha Stock</h2>
                <p class="ss-sec-sub">Informal / loose entries for Gold &amp; Silver <span class="ss-auto-tag">Auto</span></p>
            </div>
        </div>
        <span class="ss-badge">Loose</span>
    </div>

    <div class="ss-card-body">
        <div class="ss-table-box">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Metal</th>
                        <th class="text-right">Weight</th>
                        <th class="text-right ss-key-col">Fine</th>
                        <th class="text-right">Pcs</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-gold" aria-hidden="true"></span>
                                <div>
                                    <div class="ss-cell-main">Gold</div>
                                    <div class="ss-cell-sub">Loose Gold Udhar</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-gold {{ $isZero($kg['weight']) ? 'is-zero' : '' }}" data-ss="kaccha.gold.weight">{{ wt($kg['weight']) }}</td>
                        <td class="text-right ss-num ss-key-col ss-gold {{ $isZero($kg['fine']) ? 'is-zero' : '' }}" data-ss="kaccha.gold.fine">{{ wt($kg['fine']) }}</td>
                        <td class="text-right ss-num {{ (int) $kg['pcs'] === 0 ? 'is-zero' : '' }}" data-ss="kaccha.gold.pcs">{{ (int) $kg['pcs'] }}</td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-silver" aria-hidden="true"></span>
                                <div>
                                    <div class="ss-cell-main">Silver</div>
                                    <div class="ss-cell-sub">Loose Silver Udhar</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-silver {{ $isZero($ks['weight']) ? 'is-zero' : '' }}" data-ss="kaccha.silver.weight">{{ wt($ks['weight']) }}</td>
                        <td class="text-right ss-num ss-key-col ss-silver {{ $isZero($ks['fine']) ? 'is-zero' : '' }}" data-ss="kaccha.silver.fine">{{ wt($ks['fine']) }}</td>
                        <td class="text-right ss-num {{ (int) $ks['pcs'] === 0 ? 'is-zero' : '' }}" data-ss="kaccha.silver.pcs">{{ (int) $ks['pcs'] }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="ss-card-foot">Weights in gm</div>
</section>
