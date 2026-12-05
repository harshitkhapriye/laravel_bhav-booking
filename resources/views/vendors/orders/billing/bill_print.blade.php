{{-- NEW ADDITION (myapp10): Basic Final Customer Sale Bill Print (Phase 5) --}}
@php
    $shopName = config('shop.name', 'Our Shop');
    $shopAddr = config('shop.address', '');
    $shopPhone = config('shop.mobile', '');
    $shopGst = config('shop.gst_num', '');

    $party = $order->party ?? $order->customer;
    $partyName = $party
        ? ($order->custo_type === 's' ? ($party->supplier_name ?? $party->name) : ($party->custo_full_name ?? $party->name))
        : ($order->custo_name ?? 'Walk-in Customer');
    $partyPhone = $party
        ? ($party->custo_fone ?? $party->mobile ?? 'N/A')
        : ($order->custo_phone ?? 'N/A');
    $partyAddress = $party?->address ?? '';

    $settlementPayments = $order->payments->where('source', 'SALE_SETTLEMENT');
    $advancePayments = $order->payments->where('source', 'ORDER_ADVANCE');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sale Bill #{{ $bill->bill_no }}</title>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 20px; color: #111827; font-size: 13px; }
        .bill-bar { max-width: 780px; margin: 0 auto 12px; display: flex; gap: 10px; justify-content: flex-end; }
        .bill-bar button, .bill-bar a { padding: 8px 16px; border-radius: 999px; border: 1px solid #d1d5db; background: #fff; color: #111827; font-weight: 700; text-decoration: none; cursor: pointer; font-size: 13px; }
        .bill-bar .pri { background: #ea580c; border-color: #ea580c; color: #fff; }
        .bill-box { max-width: 780px; margin: 0 auto; background: #fff; padding: 28px 32px; border-radius: 10px; box-shadow: 0 4px 18px rgba(0,0,0,0.08); }
        .bill-head { display: flex; justify-content: space-between; border-bottom: 2px solid #ea580c; padding-bottom: 12px; margin-bottom: 14px; }
        .shop-name { font-size: 20px; font-weight: 800; color: #9a3412; text-transform: uppercase; }
        .muted { color: #6b7280; font-size: 12px; }
        .bill-title { text-align: right; }
        .bill-title h2 { margin: 0; font-size: 18px; letter-spacing: 1px; }
        .meta { display: flex; justify-content: space-between; gap: 16px; margin-bottom: 16px; padding: 10px 14px; border: 1px solid #e5e7eb; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th { background: #fff7ed; color: #9a3412; text-align: left; font-size: 11px; text-transform: uppercase; padding: 8px 6px; border-top: 1px solid #fdba74; border-bottom: 1px solid #fdba74; }
        td { padding: 8px 6px; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        .r { text-align: right; white-space: nowrap; }
        .summary { display: flex; justify-content: space-between; gap: 20px; align-items: flex-start; }
        .pay-list { flex: 1; border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px 14px; }
        .tot-box { width: 290px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px 14px; }
        .tot-row { display: flex; justify-content: space-between; padding: 4px 0; }
        .tot-row.grand { border-top: 1.5px solid #d1d5db; margin-top: 6px; padding-top: 8px; font-weight: 800; font-size: 15px; }
        @media print {
            body { background: #fff; padding: 0; }
            .bill-bar { display: none; }
            .bill-box { box-shadow: none; padding: 10px; }
        }
    </style>
</head>
<body>
    <div class="bill-bar">
        <button type="button" class="pri" onclick="window.print()">Print Bill</button>
        <a href="{{ route('vendor.orders.billing') }}">Back to Billing</a>
    </div>

    <div class="bill-box">
        <div class="bill-head">
            <div>
                <div class="shop-name">{{ $shopName }}</div>
                @if($shopAddr)<div class="muted">{{ $shopAddr }}</div>@endif
                <div class="muted">
                    @if($shopPhone)Ph: {{ $shopPhone }}@endif
                    @if($shopGst) | GSTIN: {{ $shopGst }}@endif
                </div>
            </div>
            <div class="bill-title">
                <h2>SALE BILL</h2>
                <div><strong>{{ $bill->bill_no }}</strong></div>
                <div class="muted">Date: {{ $bill->bill_date ? $bill->bill_date->format('d M Y') : date('d M Y') }}</div>
                <div class="muted">Order: {{ $order->order_unique }}</div>
            </div>
        </div>

        <div class="meta">
            <div>
                <div class="muted">Customer</div>
                <strong>{{ $partyName }}</strong>
                @if($partyPhone)<div class="muted">Mobile: {{ $partyPhone }}</div>@endif
                @if($partyAddress)<div class="muted">{{ $partyAddress }}</div>@endif
            </div>
            <div style="text-align:right;">
                <div class="muted">Order Date</div>
                <div>{{ $order->order_date ? date('d M Y', strtotime($order->order_date)) : '-' }}</div>
                <div class="muted">Status: Delivered</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th class="r">Qty</th>
                    <th class="r">Gross (g)</th>
                    <th class="r">Net (g)</th>
                    <th class="r">Fine (g)</th>
                    <th class="r">Making</th>
                    <th class="r">Total (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $idx => $item)
                    @php $q = $item->qty ?: 1; @endphp
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $item->product_name }}</strong>
                            <div class="muted">{{ strtoupper($item->metal_type) }} {{ $item->purity ?: ($item->touch . '%') }}</div>
                        </td>
                        <td class="r">{{ $q }}</td>
                        <td class="r">{{ number_format((float) $item->gross_wt * $q, 3) }}</td>
                        <td class="r">{{ number_format((float) $item->net_wt * $q, 3) }}</td>
                        <td class="r">{{ number_format((float) $item->fine_wt * $q, 3) }}</td>
                        <td class="r">₹{{ number_format((float) $item->making_total, 2) }}</td>
                        <td class="r"><strong>₹{{ number_format((float) $item->total_amount, 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary">
            <div class="pay-list">
                <strong>Payments &amp; Adjustments</strong>
                @if($advancePayments->isNotEmpty() || (float) $order->metal_adv_amount > 0)
                    <div class="muted" style="margin-top:6px;">Order Advance Adjusted: ₹{{ number_format((float) $bill->advance_adjusted, 2) }}</div>
                @endif
                @if($settlementPayments->isNotEmpty())
                    <div style="margin-top:8px;">
                        <div class="muted">Paid at Delivery ({{ $bill->payment_mode }}):</div>
                        @foreach($settlementPayments as $sp)
                            <div class="tot-row">
                                <span>{{ $sp->mode === 'ONLINE' ? 'Online (' . ($sp->bank->name ?? $sp->bank_name ?? 'Bank') . ')' : 'Cash' }}</span>
                                <strong>₹{{ number_format((float) $sp->amount, 2) }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endif
                @if($bill->remark)
                    <div class="muted" style="margin-top:8px;">Remark: {{ $bill->remark }}</div>
                @endif
            </div>

            <div class="tot-box">
                <div class="tot-row"><span>Items Total</span><span>₹{{ number_format((float) $bill->items_total, 2) }}</span></div>
                @if((float) $bill->misc_charges > 0)
                    <div class="tot-row"><span>Misc Charges</span><span>₹{{ number_format((float) $bill->misc_charges, 2) }}</span></div>
                @endif
                @if((float) $bill->discount > 0)
                    <div class="tot-row"><span>Discount</span><span>-₹{{ number_format((float) $bill->discount, 2) }}</span></div>
                @endif
                <div class="tot-row grand"><span>Total Amount</span><span>₹{{ number_format((float) $bill->total_amount, 2) }}</span></div>
                <div class="tot-row"><span>Advance Adjusted</span><span>-₹{{ number_format((float) $bill->advance_adjusted, 2) }}</span></div>
                <div class="tot-row"><span>Paid Now</span><span>-₹{{ number_format((float) $bill->paid_now, 2) }}</span></div>
                <div class="tot-row grand">
                    @if((float) $bill->balance < 0)
                        <span>Refund</span>
                        <span>Refund ₹{{ number_format(abs((float) $bill->balance), 2) }}</span>
                    @else
                        <span>Balance</span>
                        <span>₹{{ number_format((float) $bill->balance, 2) }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</body>
</html>
