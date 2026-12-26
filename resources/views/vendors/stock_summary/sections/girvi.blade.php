@php
    $isZero = fn ($v) => abs((float) $v) < 0.005;
@endphp
<section class="ss-card ss-sec-girvi ss-col-gir" data-section="girvi" aria-labelledby="ss-title-girvi">
    <div class="ss-card-head">
        <div class="ss-card-head-left">
            <div class="ss-sec-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="10" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
            </div>
            <div>
                <h2 class="ss-sec-title" id="ss-title-girvi">Girvi Stock</h2>
                <p class="ss-sec-sub">Pledged items &amp; principal amounts lent <span class="ss-auto-tag">Auto</span></p>
            </div>
        </div>
        <span class="ss-badge">Pledged</span>
    </div>

    <div class="ss-card-body">
        <div class="ss-girvi-caption">Girvi Summary &middot; All Pledged Items &amp; Loans</div>
        <div class="ss-girvi-grid">
            <div class="ss-girvi-tile">
                <div class="ss-tile-top">
                    <span class="ss-tile-label">Total given</span>
                    <span class="ss-tile-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/>
                        </svg>
                    </span>
                </div>
                <div class="ss-tile-val ss-num {{ $isZero($girvi['total_given']) ? 'is-zero' : '' }}" data-ss="girvi.total_given">{{ inr($girvi['total_given']) }}</div>
            </div>

            <div class="ss-girvi-tile ss-tile-pos">
                <div class="ss-tile-top">
                    <span class="ss-tile-label">Recovered</span>
                    <span class="ss-tile-icon ss-pos" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>
                        </svg>
                    </span>
                </div>
                <div class="ss-tile-val ss-num ss-pos {{ $isZero($girvi['recovered']) ? 'is-zero' : '' }}" data-ss="girvi.recovered">{{ inr($girvi['recovered']) }}</div>
            </div>

            <div class="ss-girvi-tile ss-tile-neg">
                <div class="ss-tile-top">
                    <span class="ss-tile-label">Pending</span>
                    <span class="ss-tile-icon ss-neg" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/>
                        </svg>
                    </span>
                </div>
                <div class="ss-tile-val ss-num ss-neg {{ $isZero($girvi['pending']) ? 'is-zero' : '' }}" data-ss="girvi.pending">{{ inr($girvi['pending']) }}</div>
            </div>

            <div class="ss-girvi-tile">
                <div class="ss-tile-top">
                    <span class="ss-tile-label">Total items</span>
                    <span class="ss-tile-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                            <path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>
                        </svg>
                    </span>
                </div>
                <div class="ss-tile-val ss-num {{ (int) $girvi['total_items'] === 0 ? 'is-zero' : '' }}" data-ss="girvi.total_items">{{ (int) $girvi['total_items'] }}</div>
            </div>
        </div>
    </div>
    <div class="ss-card-foot">Principal &amp; pledged item count</div>
</section>
