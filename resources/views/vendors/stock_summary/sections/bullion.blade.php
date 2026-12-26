@php
    $isZero = fn ($v) => abs((float) $v) < 0.0005;
@endphp
<section class="ss-card ss-sec-bullion ss-col-bul" data-section="bullion" aria-labelledby="ss-title-bullion">
    <div class="ss-card-head">
        <div class="ss-card-head-left">
            <div class="ss-sec-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 17l2-7h10l2 7H5z"/><path d="M9 10l1.5-5h3L15 10"/>
                </svg>
            </div>
            <div>
                <h2 class="ss-sec-title" id="ss-title-bullion">Bullion Stock</h2>
                <p class="ss-sec-sub">Pure metal reserves &mdash; 24K Gold &amp; 999 Silver</p>
            </div>
        </div>
        <span class="ss-badge">Fine</span>
    </div>

    <div class="ss-card-body">
        <div class="ss-table-box">
            <table class="ss-table">
                <thead>
                    <tr>
                        <th>Metal</th>
                        <th class="text-right ss-key-col">Total fine</th>
                        <th class="ss-edit-col"><span class="sr-only">Edit</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-gold" aria-hidden="true"></span>
                                <div>
                                    <div class="ss-cell-main">Fine Gold 24K</div>
                                    <div class="ss-cell-sub">24K Pure Holdings</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-key-col ss-gold {{ $isZero($bullion['gold_fine']) ? 'is-zero' : '' }}" data-ss="bullion.gold_fine">{{ wt($bullion['gold_fine']) }}</td>
                        <td class="ss-edit-col">
                            <button type="button"
                                    class="ss-edit-btn"
                                    data-edit-type="bullion_gold"
                                    data-edit-label="Fine Gold 24K (gm)"
                                    data-edit-field="fine_weight"
                                    data-edit-unit="gm"
                                    data-edit-step="0.001"
                                    data-edit-decimals="3"
                                    data-edit-value="{{ number_format((float) $bullion['gold_fine'], 3, '.', '') }}"
                                    aria-label="Edit Fine Gold 24K fine weight"
                                    aria-expanded="false"
                                    aria-controls="ssEditModal">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                            </button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ss-label-row">
                                <span class="ss-dot ss-dot-silver" aria-hidden="true"></span>
                                <div>
                                    <div class="ss-cell-main">Fine Silver 999</div>
                                    <div class="ss-cell-sub">999 Pure Holdings</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right ss-num ss-key-col ss-silver {{ $isZero($bullion['silver_fine']) ? 'is-zero' : '' }}" data-ss="bullion.silver_fine">{{ wt($bullion['silver_fine']) }}</td>
                        <td class="ss-edit-col">
                            <button type="button"
                                    class="ss-edit-btn"
                                    data-edit-type="bullion_silver"
                                    data-edit-label="Fine Silver 999 (gm)"
                                    data-edit-field="fine_weight"
                                    data-edit-unit="gm"
                                    data-edit-step="0.001"
                                    data-edit-decimals="3"
                                    data-edit-value="{{ number_format((float) $bullion['silver_fine'], 3, '.', '') }}"
                                    aria-label="Edit Fine Silver 999 fine weight"
                                    aria-expanded="false"
                                    aria-controls="ssEditModal">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="ss-card-foot">Editable &middot; Weights in gm</div>
</section>
