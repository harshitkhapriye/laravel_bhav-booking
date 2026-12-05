{{-- =====================================================================
     NEW ADDITION (v12): the order receipt itself (A4 "classic" or "thermal" 80mm), drawn from Order setting.
     Needs: $order, $partyName, $partyPhone, $partyAddress (same variables print.blade.php already gets)
     Optional: $S = settings array (default: OrderSetting::forShop())
     Same markup / classes as the live preview on the setting page (settings/preview.blade.php).
     ===================================================================== --}}
@php
    if (!isset($S) || !is_array($S)) {
        try { $S = class_exists(\App\Models\OrderSetting::class) ? \App\Models\OrderSetting::forShop() : []; } catch (\Throwable $e) { $S = []; }
    }
    $S = array_merge([
        'receipt_format' => 'classic', 'receipt_title' => 'Order receipt', 'show_shop_header' => true, 'show_remark' => true, 'show_payment' => true,
        'show_signature' => true, 'show_urgent' => true, 'print_columns' => ['item', 'purity', 'qty', 'gross', 'fine', 'amount'], 'metal_adv_on_receipt' => 'amount',
        'logo_image' => '', 'signature_image' => '', 'watermark_image' => '', 'watermark_opacity' => 6, 'shop_tagline' => '',
    ], (array) $S);

    // NEW ADDITION (myapp10): shop details fallback to config/shop.php when no auth user branch is present
    $jrcBranch = optional(optional(auth()->user())->shopbranch);
    $jrcShop = [
        'name' => $jrcBranch->branch_name ?? $jrcBranch->name ?? config('shop.name', 'Our Shop'),
        'addr' => $jrcBranch->address ?? config('shop.address', ''),
        'phone' => $jrcBranch->mobile_no ?? config('shop.mobile', ''),
        'gst' => $jrcBranch->gst_num ?? config('shop.gst_num', ''),
    ];
    if (empty($S['logo_image']) && config('shop.logo_path')) {
        $S['logo_image'] = asset(ltrim((string) config('shop.logo_path'), '/'));
    }
    $jrcInr = function ($n) {   // Indian format: 1,23,456
        $n = (int) round((float) $n); $neg = $n < 0; $s = (string) abs($n);
        if (strlen($s) > 3) { $last = substr($s, -3); $rest = substr($s, 0, -3); $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest); $s = $rest . ',' . $last; }
        return ($neg ? '-' : '') . '₹' . $s;
    };
    $jrcWords = function ($n) {
        $n = (int) round(abs((float) $n)); if (!$n) return 'Zero';
        $a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $t = function ($x) use ($a, $b) { return $x < 20 ? $a[$x] : $b[intdiv($x, 10)] . ($x % 10 ? ' ' . $a[$x % 10] : ''); };
        $h = function ($x) use ($a, $t) { return ($x > 99 ? $a[intdiv($x, 100)] . ' Hundred' . ($x % 100 ? ' ' : '') : '') . ($x % 100 ? $t($x % 100) : ''); };
        $r = ''; $cr = intdiv($n, 10000000); $n %= 10000000; $lk = intdiv($n, 100000); $n %= 100000; $th = intdiv($n, 1000); $n %= 1000;
        if ($cr) $r .= $h($cr) . ' Crore '; if ($lk) $r .= $t($lk) . ' Lakh '; if ($th) $r .= $t($th) . ' Thousand '; if ($n) $r .= $h($n);
        return trim($r);
    };
    $jrcG = fn ($v) => (float) $v > 0 ? number_format((float) $v, 3) : '—';

    /* items -> one row each (use saved making_total / metal_value when order snapshot exists; fallback only when making_weight_basis is NULL) */
    // NEW ADDITION (myapp10): prefer saved making_total & metal_value columns; fallback to current setting only for legacy NULL-basis orders
    $jrcHasSnapshot = $order->making_weight_basis !== null;
    $jrcMakingBasis = ($S['making_weight_basis'] ?? 'gross') === 'net' ? 'net' : 'gross';
    $jrcRows = [];
    foreach ($order->items as $it) {
        $q = $it->qty ?: 1;
        $pur = $it->purity ?: ($it->touch ? $it->touch . '%' : '');
        if ($pur && is_numeric($pur)) $pur .= '%';
        $gross = (float) $it->gross_wt * $q; $net = (float) $it->net_wt * $q;
        $mkType = (string) ($it->making_type ?? 'per_gram');
        $mkRate = (float) ($it->making_charge ?? 0);
        $labRate = (float) ($it->labor_charge ?? 0);
        if ($jrcHasSnapshot) {
            $mk = (float) ($it->making_total ?? 0);
            $metalVal = (float) ($it->metal_value ?? 0);
        } else {
            $basisWt = $jrcMakingBasis === 'net' ? (float) $it->net_wt : (float) $it->gross_wt;
            $mk = match ($mkType) {
                'per_piece' => round(($mkRate * $q) + ($labRate * $q), 2),
                'fixed' => round($mkRate + ($labRate * $q), 2),
                default => round(($mkRate * $basisWt * $q) + ($labRate * $q), 2),
            };
            $metalVal = round((float) $it->fine_wt * (float) ($it->rate ?? 0) * $q, 2);
        }
        $mkLabel = match ($mkType) {
            'per_piece' => '/pc',
            'fixed' => 'Fixed',
            default => '/gm',
        };
        // HOOK FOR SENIOR: item line amount. Change the field name if the item stores it differently.
        $amt = $it->total_amount ?? $it->amount ?? $it->item_total ?? null;
        $jrcRows[] = [
            'item' => $it->product_name, 'purity' => $pur, 'qty' => $q, 'size' => $it->size ?: '',
            'gross' => $gross, 'less' => max(0, $gross - $net), 'net' => $net, 'wastage' => (float) ($it->wastage_per ?? 0) * $q,
            'fine' => (float) $it->fine_wt * $q, 'making' => $mk, 'making_label' => $mkLabel, 'metal_value' => $metalVal,
            'labour' => $labRate * $q, 'remark' => $it->item_remarks ?? '', 'amount' => $amt !== null ? (float) $amt : null,
        ];
    }
    $jrcCols = array_values((array) $S['print_columns']) ?: ['item', 'amount'];
    $jrcHead = ['item' => 'Item name', 'purity' => 'Carat / Purity', 'qty' => 'Qty', 'size' => 'Size', 'gross' => 'Gross (g)', 'less' => 'Less (g)', 'net' => 'Net (g)',
                'wastage' => 'Wastage (g)', 'fine' => 'Fine (g)', 'making' => 'Making', 'labour' => 'Labour', 'remark' => 'Remark', 'amount' => 'Amount (₹)'];
    $jrcNum = ['qty', 'gross', 'less', 'net', 'wastage', 'fine', 'making', 'labour', 'amount'];
    $jrcCell = function ($k, $r) use ($jrcG, $jrcInr) {
        switch ($k) {
            case 'gross': case 'less': case 'net': case 'wastage': case 'fine': return $jrcG($r[$k]);
            case 'making': return $r['making'] > 0 ? ($jrcInr($r['making']) . ' <small style="color:#64748B">(' . e($r['making_label']) . ')</small>') : '—';
            case 'labour': return $r[$k] > 0 ? $jrcInr($r[$k]) : '—';
            case 'amount': return $r['amount'] ? $jrcInr($r['amount']) : '—';
            case 'qty': return $r['qty'];
            default: return $r[$k] !== '' && $r[$k] !== null ? e($r[$k]) : '—';
        }
    };
    $jrcSum = fn ($k) => array_sum(array_map(fn ($r) => (float) $r[$k], $jrcRows));

    /* money */
    $jrcGrand = (float) $order->total_payable;
    $jrcBal = (float) $order->balance_due;
    $jrcPaid = $jrcGrand - $jrcBal;
    $jrcPays = [];
    if ((float) $order->cash_adv > 0) $jrcPays[] = ['Cash', $jrcInr($order->cash_adv)];
    // NEW ADDITION (myapp10): show individual online payment bank lines when recorded
    $jrcOnlineRows = $order->relationLoaded('payments') ? $order->payments->where('mode', 'ONLINE') : collect();
    if ($jrcOnlineRows->isNotEmpty()) {
        foreach ($jrcOnlineRows as $jrcPay) {
            if ((float) $jrcPay->amount > 0) {
                $jrcPays[] = ['Online · ' . ($jrcPay->bank->name ?? $jrcPay->bank_name ?? optional($order->bank)->name ?? 'Bank'), $jrcInr($jrcPay->amount)];
            }
        }
    } elseif ((float) $order->online_adv > 0) {
        $jrcPays[] = ['Online · ' . (optional($order->bank)->name ?? 'Bank'), $jrcInr($order->online_adv)];
    }
    $jrcGw = method_exists($order, 'getGoldAdvWeight') ? (float) $order->getGoldAdvWeight() : 0;
    $jrcSw = method_exists($order, 'getSilverAdvWeight') ? (float) $order->getSilverAdvWeight() : 0;
    $jrcBoth = ($S['metal_adv_on_receipt'] ?? 'amount') === 'weight_amount';
    if ($jrcGw > 0) $jrcPays[] = ['Gold advance', ($jrcBoth ? number_format($jrcGw, 3) . ' g · ' : '') . $jrcInr($order->gold_adv_amount)];
    if ($jrcSw > 0) $jrcPays[] = ['Silver advance', ($jrcBoth ? number_format($jrcSw, 3) . ' g · ' : '') . $jrcInr($order->silver_adv_amount)];

    $jrcTag = trim((string) $S['shop_tagline']);
    $jrcTitle = strtoupper(trim((string) $S['receipt_title']) ?: 'Order receipt');
    $jrcUrgent = $order->is_urgent && $S['show_urgent'];
    $jrcOd = $order->order_date ? date('d M Y', strtotime($order->order_date)) : '—';
    $jrcDd = $order->delivery_date ? date('d M Y', strtotime($order->delivery_date)) : 'Not set';
    $jrcPhone = $partyPhone && $partyPhone !== 'N/A' ? $partyPhone : '';
@endphp

@if (($S['receipt_format'] ?? 'classic') === 'thermal')
    {{-- ===================== Thermal 80mm ===================== --}}
    @php $jrcSub = array_values(array_diff($jrcCols, ['item', 'amount', 'remark'])); $jrcAmtOn = in_array('amount', $jrcCols);
         $jrcShort = ['purity' => '', 'qty' => 'Qty ', 'size' => 'Size ', 'gross' => 'Gr ', 'less' => 'Less ', 'net' => 'Net ', 'wastage' => 'Wst ', 'fine' => 'Fine ', 'making' => 'Mk ', 'labour' => 'Lab ']; @endphp
    <div class="jrc jrc-th">
        @if ($S['show_shop_header'])
            <div class="t-shop">
                @if ($S['logo_image'])<img class="t-logo" src="{{ $S['logo_image'] }}" alt="">@endif
                <b>{{ $jrcShop['name'] }}</b>@if($jrcTag)<small>{{ $jrcTag }}</small>@endif
                @if($jrcShop['addr'])<small>{{ $jrcShop['addr'] }}</small>@endif
                @if($jrcShop['phone'])<small>Ph {{ $jrcShop['phone'] }}</small>@endif
            </div>
        @endif
        <div class="t-ttl">{{ $jrcTitle }}@if($jrcUrgent) <i>URGENT</i>@endif</div>
        <div class="t-meta">
            <div><span>No</span><b>{{ $order->order_unique }}</b></div><div><span>Date</span><b>{{ $jrcOd }}</b></div>
            <div class="w"><span>Name</span><b>{{ $partyName }}</b></div>
            @if($jrcPhone)<div><span>Mob</span><b>{{ $jrcPhone }}</b></div>@endif
            <div><span>Due</span><b>{{ $jrcDd }}</b></div>
        </div>
        <div class="t-ih"><span>Item</span>@if($jrcAmtOn)<span>Amount</span>@endif</div>
        @foreach ($jrcRows as $i => $r)
            @php $det = collect($jrcSub)->map(function ($k) use ($r, $jrcShort, $jrcCell) { $v = strip_tags((string) $jrcCell($k, $r)); return $v !== '—' && $v !== '' ? ($jrcShort[$k] ?? '') . $v : null; })->filter()->implode(' · '); @endphp
            <div class="t-it"><div class="t-r"><span>{{ $i + 1 }}. {{ $r['item'] }}</span>@if($jrcAmtOn)<b>{!! $jrcCell('amount', $r) !!}</b>@endif</div>
                @if($det)<small>{{ $det }}</small>@endif
                @if($r['metal_value'] > 0 || (!in_array('making', $jrcCols) && $r['making'] > 0))
                    <small>@if($r['metal_value'] > 0)Metal {{ $jrcInr($r['metal_value']) }}@endif @if(!in_array('making', $jrcCols) && $r['making'] > 0)@if($r['metal_value'] > 0) · @endif Making {{ $jrcInr($r['making']) }} ({{ $r['making_label'] }})@endif</small>
                @endif
                @if($r['remark'] && in_array('remark', $jrcCols))<small>Note: {{ $r['remark'] }}</small>@endif</div>
        @endforeach
        <div class="t-sep"></div>
        @if ($S['show_payment'])
            @if ($jrcGrand > 0)
                <div class="t-r big"><span>Total</span><b>{{ $jrcInr($jrcGrand) }}</b></div>
                @if (count($jrcPays) > 1) @foreach ($jrcPays as $p)<div class="t-r sm"><span>{{ $p[0] }}</span><b>{{ $p[1] }}</b></div>@endforeach @endif
                <div class="t-r"><span>Advance</span><b>{{ $jrcInr($jrcPaid) }}</b></div>
                <div class="t-r big"><span>{{ $jrcBal < 0 ? 'Extra paid' : ($jrcBal == 0 ? 'Fully paid' : 'Balance') }}</span><b>{{ $jrcBal == 0 ? '✓' : $jrcInr(abs($jrcBal)) }}</b></div>
            @else
                <div class="t-r"><span>Total</span><b>At billing</b></div>
                <div class="t-r big"><span>Advance</span><b>{{ $jrcInr($jrcPaid) }}</b></div>
            @endif
        @endif
        @if ($S['show_remark'] && $order->remarks)<div class="t-note">Remark: {{ $order->remarks }}</div>@endif
        @if ($S['show_signature'])<div class="t-sign">Sign: ________________</div>@endif
        <div class="t-foot">Thank you · Visit again</div>
    </div>
@else
    {{-- ===================== A4 classic ===================== --}}
    <div class="jrc">
        @if ($S['watermark_image'])<img class="jrc-wm" src="{{ $S['watermark_image'] }}" alt="" style="opacity:{{ max(1, min(100, (int) $S['watermark_opacity'])) / 100 }}">@endif
        @if ($S['show_shop_header'])
            <div class="jrc-top">
                <div class="jrc-shop">
                    @if ($S['logo_image'])<img class="jrc-logo-img" src="{{ $S['logo_image'] }}" alt="Shop logo">@else<span class="jrc-logo">{{ strtoupper(mb_substr($jrcShop['name'], 0, 2)) }}</span>@endif
                    <div><b>{{ $jrcShop['name'] }}</b>@if($jrcTag)<small class="jrc-tag">{{ $jrcTag }}</small>@endif
                        @if($jrcShop['addr'])<small>{{ $jrcShop['addr'] }}</small>@endif
                        <small>@if($jrcShop['phone'])📞 {{ $jrcShop['phone'] }}@endif @if($jrcShop['gst']) · GSTIN {{ $jrcShop['gst'] }}@endif</small></div>
                </div>
                <div class="jrc-title"><b>{{ $jrcTitle }}</b>@if($jrcUrgent)<span class="jrc-urg">⚡ URGENT</span>@endif<small>Customer copy</small></div>
            </div>
        @else
            <div class="jrc-title solo"><b>{{ $jrcTitle }}</b>@if($jrcUrgent)<span class="jrc-urg">⚡ URGENT</span>@endif</div>
        @endif

        <div class="jrc-info">
            <div class="jrc-to"><span class="jrc-lbl">{{ $partyType ?? 'Customer' }}</span><b>{{ $partyName }}</b>
                @if($jrcPhone)<small>📞 {{ $jrcPhone }}</small>@else<small style="color:#9CA3AF">Mobile not added</small>@endif
                @if(!empty($partyAddress) && $partyAddress !== 'N/A')<small>{{ $partyAddress }}</small>@endif</div>
            <div class="jrc-meta"><div><span>Order no.</span><b>{{ $order->order_unique }}</b></div><div><span>Order date</span><b>{{ $jrcOd }}</b></div>
                <div><span>Delivery date</span><b>{{ $jrcDd }}</b></div><div><span>Items</span><b>{{ count($jrcRows) }}</b></div></div>
        </div>

        <table class="jrc-tbl">
            <thead><tr><th class="c">#</th>@foreach($jrcCols as $k)<th class="{{ in_array($k, $jrcNum) ? 'r' : '' }}">{{ $jrcHead[$k] ?? $k }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($jrcRows as $i => $r)
                    <tr><td class="c">{{ $i + 1 }}</td>@foreach($jrcCols as $k)
                        <td class="{{ in_array($k, $jrcNum) ? 'r' : '' }}">@if($k === 'item')<b>{{ $r['item'] }}</b>@if($r['remark'] && !in_array('remark', $jrcCols))<small>{{ $r['remark'] }}</small>@endif @if($r['metal_value'] > 0 || (!in_array('making', $jrcCols) && $r['making'] > 0))<small>@if($r['metal_value'] > 0)Metal {{ $jrcInr($r['metal_value']) }}@endif @if(!in_array('making', $jrcCols) && $r['making'] > 0)@if($r['metal_value'] > 0) · @endif Making {{ $jrcInr($r['making']) }} ({{ $r['making_label'] }})@endif</small>@endif @else{!! $jrcCell($k, $r) !!}@endif</td>
                    @endforeach</tr>
                @endforeach
            </tbody>
            <tfoot><tr><td></td>@foreach($jrcCols as $k)
                <td class="{{ in_array($k, $jrcNum) ? 'r' : '' }}">@if($k === 'item')<b>Total</b>@elseif($k === 'qty'){{ $jrcSum('qty') }}@elseif(in_array($k, ['gross', 'less', 'net', 'wastage', 'fine'])){{ $jrcG($jrcSum($k)) }}@elseif($k === 'amount')<b>{{ $jrcSum('amount') > 0 ? $jrcInr($jrcSum('amount')) : '—' }}</b>@endif</td>
            @endforeach</tr></tfoot>
        </table>

        <div class="jrc-low">
            <div class="jrc-left">
                @if ($jrcGrand > 0)<div class="jrc-words"><span class="jrc-lbl">Amount in words</span>Rupees {{ $jrcWords($jrcGrand) }} only</div>@endif
                @if ($S['show_payment'] && count($jrcPays))
                    <div class="jrc-box"><span class="jrc-lbl">Advance received</span>@foreach ($jrcPays as $p)<div class="jrc-r"><span>{{ $p[0] }}</span><b>{{ $p[1] }}</b></div>@endforeach</div>
                @endif
                @if ($S['show_remark'] && $order->remarks)<div class="jrc-box"><span class="jrc-lbl">Remark</span>{{ $order->remarks }}</div>@endif
            </div>
            @if ($S['show_payment'])
                <div class="jrc-tot">
                    @if ((float) $order->total_making > 0)<div><span>Making charges</span><b>{{ $jrcInr($order->total_making) }}</b></div>@endif
                    @if ((float) $order->misc_charges > 0)<div><span>Other charges</span><b>{{ $jrcInr($order->misc_charges) }}</b></div>@endif
                    @if ($jrcGrand > 0)
                        <div class="g"><span>Total amount</span><b>{{ $jrcInr($jrcGrand) }}</b></div>
                        <div class="p"><span>Advance</span><b>{{ $jrcInr($jrcPaid) }}</b></div>
                        <div class="d {{ $jrcBal <= 0 ? 'ok' : '' }}"><span>{{ $jrcBal < 0 ? 'Extra paid' : ($jrcBal == 0 ? 'Fully paid' : 'Balance due') }}</span><b>{{ $jrcBal == 0 ? '✓' : $jrcInr(abs($jrcBal)) }}</b></div>
                    @else
                        <div class="g"><span>Total amount</span><b style="color:#92400E;font-size:12px">Fixed at billing</b></div>
                        <div class="p"><span>Advance</span><b>{{ $jrcInr($jrcPaid) }}</b></div>
                        <div class="d ok"><span>Advance is adjusted in the final bill</span><b></b></div>
                    @endif
                </div>
            @endif
        </div>

        @if ($S['show_signature'])
            <div class="jrc-sign"><div><i></i>Customer signature</div>
                <div>@if($S['signature_image'])<img class="jrc-sig-img" src="{{ $S['signature_image'] }}" alt="Signature">@endif<i></i>For {{ $jrcShop['name'] }}<br>Authorised signature</div></div>
        @endif
        <div class="jrc-foot">This is a computer generated receipt · Thank you for your order</div>
    </div>
@endif
