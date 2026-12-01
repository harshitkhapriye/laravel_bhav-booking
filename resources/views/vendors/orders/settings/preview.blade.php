{{-- =====================================================================
     NEW ADDITION (v12): live receipt preview on the setting page.
     window.JOS_RECEIPT(settings) -> HTML of a SAMPLE order receipt, same markup / classes as the real receipt
     (receive/receipt/doc.blade.php), so the preview looks like the real print. Styles: receive/receipt/css.
     window.JOS_DEMO -> demo images (logo / signature / watermark) to try the branding without uploading.
     ===================================================================== --}}
@include('vendors.orders.receive.receipt.css')
<script>
(function () {
    var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var inr = function (n) { return '₹' + Math.round(n).toLocaleString('en-IN'); };
    var g3 = function (v) { return v > 0 ? (+v).toFixed(3) : '—'; };
    function words(n) {
        n = Math.round(Math.abs(n)); if (!n) return 'Zero';
        var a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'],
            b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        var t = function (x) { return x < 20 ? a[x] : b[Math.floor(x / 10)] + (x % 10 ? ' ' + a[x % 10] : ''); },
            h = function (x) { return (x > 99 ? a[Math.floor(x / 100)] + ' Hundred' + (x % 100 ? ' ' : '') : '') + (x % 100 ? t(x % 100) : ''); };
        var r = '', cr = Math.floor(n / 1e7); n %= 1e7; var lk = Math.floor(n / 1e5); n %= 1e5; var th = Math.floor(n / 1e3); n %= 1e3;
        if (cr) r += h(cr) + ' Crore '; if (lk) r += t(lk) + ' Lakh '; if (th) r += t(th) + ' Thousand '; if (n) r += h(n); return r.trim();
    }
    var svg = function (x) { return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(x); };
    var LOGOS = [
        ['Gold ring', svg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F7D774"/><stop offset="1" stop-color="#B8860B"/></linearGradient></defs><circle cx="60" cy="60" r="56" fill="#7A3A0C"/><circle cx="60" cy="66" r="26" fill="none" stroke="url(#g)" stroke-width="8"/><path d="M48 38 60 22 72 38 60 46z" fill="#E0F2FE" stroke="#fff" stroke-width="2"/><text x="60" y="108" font-family="Georgia,serif" font-size="13" font-weight="700" fill="#F7D774" text-anchor="middle">JEWELLERS</text></svg>')],
        ['Monogram', svg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><rect x="4" y="4" width="112" height="112" rx="26" fill="#F07A1A"/><rect x="12" y="12" width="96" height="96" rx="20" fill="none" stroke="#FFE2C6" stroke-width="2"/><text x="60" y="76" font-family="Georgia,serif" font-size="48" font-weight="700" fill="#fff" text-anchor="middle">JU</text></svg>')],
        ['Diamond', svg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><circle cx="60" cy="60" r="56" fill="#0F3D3E"/><path d="M30 48 44 30h32l14 18-30 44z" fill="#A7F3D0" stroke="#fff" stroke-width="3" stroke-linejoin="round"/><path d="M30 48h60M44 30l16 18 16-18M60 48v44" stroke="#fff" stroke-width="2" fill="none"/></svg>')]
    ];
    window.JOS_DEMO = {
        logo_image: LOGOS, watermark_image: LOGOS,
        signature_image: [
            ['Signature', svg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 90"><path d="M12 62c18-30 30-44 36-38s-14 40-6 42 22-34 30-30-6 26 2 26 14-20 22-18 0 16 8 16 20-14 30-16 6 10 16 8 30-12 46-14" fill="none" stroke="#1E3A8A" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M40 74c50 4 110 2 170-6" stroke="#1E3A8A" stroke-width="2" fill="none" stroke-linecap="round"/></svg>')],
            ['Round seal', svg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><g fill="none" stroke="#B91C1C" opacity=".85"><circle cx="60" cy="60" r="54" stroke-width="4"/><circle cx="60" cy="60" r="40" stroke-width="2"/></g><path id="c" d="M60 60m-47 0a47 47 0 1 1 94 0a47 47 0 1 1-94 0" fill="none"/><text font-family="Arial" font-size="11" font-weight="700" fill="#B91C1C" letter-spacing="2"><textPath href="#c">JEWELLERS • AUTHORISED SEAL •</textPath></text><text x="60" y="56" font-family="Arial" font-size="12" font-weight="800" fill="#B91C1C" text-anchor="middle">PAID</text><text x="60" y="72" font-family="Arial" font-size="9" fill="#B91C1C" text-anchor="middle">AUTHORISED</text></svg>')]
        ]
    };

    /* sample order for the preview (not saved anywhere) */
    var SHOP = window.JOS_SHOP || { name: 'Your shop name', addr: 'Shop address, City', phone: '98930 00000', gst: '23ABCDE1234F1Z5' };
    var O = { no: 'ORD-1024', cust: 'Arjun Singh', mob: '99070 12388', od: '28 Nov 2026', dd: '02 Dec 2026', urgent: true, rem: 'Wedding set · 3 items, urgent delivery',
        total: 613066, making: 0, misc: 500, paid: 95776,
        items: [
            { item: 'Rope chain', purity: '22K', qty: 1, size: '20 in', gross: 14.5, less: 0, net: 14.5, wastage: 0.3, fine: 13.624, making: 7250, labour: 300, remark: '', amount: 208892 },
            { item: 'Kada', purity: '22K', qty: 2, size: '2.6', gross: 22, less: 0.2, net: 21.8, wastage: 0.4, fine: 19.984, making: 10900, labour: 400, remark: '', amount: 307644 },
            { item: 'Jhumka', purity: '18K', qty: 1, size: '', gross: 8.3, less: 0, net: 8.3, wastage: 0, fine: 6.225, making: 4150, labour: 200, remark: 'Meenakari design', amount: 96030 }
        ],
        pays: [['Cash', 20000], ['Online · SBI', 25000], ['Gold advance', 38806, 2.76], ['Silver advance', 11970, 50]]
    };
    var HEAD = { item: 'Item name', purity: 'Carat / Purity', qty: 'Qty', size: 'Size', gross: 'Gross (g)', less: 'Less (g)', net: 'Net (g)', wastage: 'Wastage (g)', fine: 'Fine (g)', making: 'Making', labour: 'Labour', remark: 'Remark', amount: 'Amount (₹)' },
        NUM = ['qty', 'gross', 'less', 'net', 'wastage', 'fine', 'making', 'labour', 'amount'];
    function cell(k, r) {
        if (['gross', 'less', 'net', 'wastage', 'fine'].indexOf(k) >= 0) return g3(r[k]);
        if (k === 'making' || k === 'labour' || k === 'amount') return r[k] > 0 ? inr(r[k]) : '—';
        if (k === 'qty') return r.qty;
        return r[k] ? esc(r[k]) : '—';
    }
    var sum = function (k) { return O.items.reduce(function (a, r) { return a + (+r[k] || 0); }, 0); };

    window.JOS_RECEIPT = function (S) {
        S = S || {};
        var cols = (S.print_columns && S.print_columns.length) ? S.print_columns : ['item', 'amount'],
            tag = String(S.shop_tagline || '').trim(), title = (String(S.receipt_title || '').trim() || 'Order receipt').toUpperCase(),
            urg = O.urgent && S.show_urgent !== false, bal = O.total - O.paid, both = S.metal_adv_on_receipt === 'weight_amount';
        var pays = O.pays.map(function (p) { return [p[0], (both && p[2] ? p[2].toFixed(3) + ' g · ' : '') + inr(p[1])]; });
        if (S.receipt_format === 'thermal') {
            var sub2 = cols.filter(function (k) { return ['item', 'amount', 'remark'].indexOf(k) < 0; }), amtOn = cols.indexOf('amount') >= 0,
                SH = { purity: '', qty: 'Qty ', size: 'Size ', gross: 'Gr ', less: 'Less ', net: 'Net ', wastage: 'Wst ', fine: 'Fine ', making: 'Mk ', labour: 'Lab ' };
            return '<div class="jrc jrc-th">' +
                (S.show_shop_header !== false ? '<div class="t-shop">' + (S.logo_image ? '<img class="t-logo" src="' + esc(S.logo_image) + '" alt="">' : '') + '<b>' + esc(SHOP.name) + '</b>' + (tag ? '<small>' + esc(tag) + '</small>' : '') + '<small>' + esc(SHOP.addr) + '</small><small>Ph ' + esc(SHOP.phone) + '</small></div>' : '') +
                '<div class="t-ttl">' + esc(title) + (urg ? ' <i>URGENT</i>' : '') + '</div>' +
                '<div class="t-meta"><div><span>No</span><b>' + O.no + '</b></div><div><span>Date</span><b>' + O.od + '</b></div><div class="w"><span>Name</span><b>' + O.cust + '</b></div><div><span>Mob</span><b>' + O.mob + '</b></div><div><span>Due</span><b>' + O.dd + '</b></div></div>' +
                '<div class="t-ih"><span>Item</span>' + (amtOn ? '<span>Amount</span>' : '') + '</div>' +
                O.items.map(function (r, i) {
                    var det = sub2.map(function (k) { var v = String(cell(k, r)); return v !== '—' && v !== '' ? (SH[k] || '') + v : ''; }).filter(Boolean).join(' · ');
                    return '<div class="t-it"><div class="t-r"><span>' + (i + 1) + '. ' + esc(r.item) + '</span>' + (amtOn ? '<b>' + inr(r.amount) + '</b>' : '') + '</div>' + (det ? '<small>' + det + '</small>' : '') + (r.remark && cols.indexOf('remark') >= 0 ? '<small>Note: ' + esc(r.remark) + '</small>' : '') + '</div>';
                }).join('') + '<div class="t-sep"></div>' +
                (S.show_payment !== false ? '<div class="t-r big"><span>Total</span><b>' + inr(O.total) + '</b></div>' + pays.map(function (p) { return '<div class="t-r sm"><span>' + p[0] + '</span><b>' + p[1] + '</b></div>'; }).join('') +
                    '<div class="t-r"><span>Advance</span><b>' + inr(O.paid) + '</b></div><div class="t-r big"><span>Balance</span><b>' + inr(bal) + '</b></div>' : '') +
                (S.show_remark !== false ? '<div class="t-note">Remark: ' + esc(O.rem) + '</div>' : '') +
                (S.show_signature !== false ? '<div class="t-sign">Sign: ________________</div>' : '') + '<div class="t-foot">Thank you · Visit again</div></div>';
        }
        var op = Math.max(1, Math.min(100, +S.watermark_opacity || 6)) / 100;
        return '<div class="jrc">' + (S.watermark_image ? '<img class="jrc-wm" src="' + esc(S.watermark_image) + '" alt="" style="opacity:' + op + '">' : '') +
            (S.show_shop_header !== false
                ? '<div class="jrc-top"><div class="jrc-shop">' + (S.logo_image ? '<img class="jrc-logo-img" src="' + esc(S.logo_image) + '" alt="">' : '<span class="jrc-logo">' + esc(SHOP.name.slice(0, 2).toUpperCase()) + '</span>') +
                  '<div><b>' + esc(SHOP.name) + '</b>' + (tag ? '<small class="jrc-tag">' + esc(tag) + '</small>' : '') + '<small>' + esc(SHOP.addr) + '</small><small>📞 ' + esc(SHOP.phone) + (SHOP.gst ? ' · GSTIN ' + esc(SHOP.gst) : '') + '</small></div></div>' +
                  '<div class="jrc-title"><b>' + esc(title) + '</b>' + (urg ? '<span class="jrc-urg">⚡ URGENT</span>' : '') + '<small>Customer copy</small></div></div>'
                : '<div class="jrc-title solo"><b>' + esc(title) + '</b>' + (urg ? '<span class="jrc-urg">⚡ URGENT</span>' : '') + '</div>') +
            '<div class="jrc-info"><div class="jrc-to"><span class="jrc-lbl">Customer</span><b>' + O.cust + '</b><small>📞 ' + O.mob + '</small></div>' +
            '<div class="jrc-meta"><div><span>Order no.</span><b>' + O.no + '</b></div><div><span>Order date</span><b>' + O.od + '</b></div><div><span>Delivery date</span><b>' + O.dd + '</b></div><div><span>Items</span><b>' + O.items.length + '</b></div></div></div>' +
            '<table class="jrc-tbl"><thead><tr><th class="c">#</th>' + cols.map(function (k) { return '<th class="' + (NUM.indexOf(k) >= 0 ? 'r' : '') + '">' + HEAD[k] + '</th>'; }).join('') + '</tr></thead><tbody>' +
            O.items.map(function (r, i) { return '<tr><td class="c">' + (i + 1) + '</td>' + cols.map(function (k) { return '<td class="' + (NUM.indexOf(k) >= 0 ? 'r' : '') + '">' + (k === 'item' ? '<b>' + esc(r.item) + '</b>' + (r.remark && cols.indexOf('remark') < 0 ? '<small>' + esc(r.remark) + '</small>' : '') : cell(k, r)) + '</td>'; }).join('') + '</tr>'; }).join('') +
            '</tbody><tfoot><tr><td></td>' + cols.map(function (k) { return '<td class="' + (NUM.indexOf(k) >= 0 ? 'r' : '') + '">' + (k === 'item' ? '<b>Total</b>' : k === 'qty' ? sum('qty') : ['gross', 'less', 'net', 'wastage', 'fine'].indexOf(k) >= 0 ? g3(sum(k)) : k === 'amount' ? '<b>' + inr(sum('amount')) + '</b>' : '') + '</td>'; }).join('') + '</tr></tfoot></table>' +
            '<div class="jrc-low"><div class="jrc-left"><div class="jrc-words"><span class="jrc-lbl">Amount in words</span>Rupees ' + words(O.total) + ' only</div>' +
            (S.show_payment !== false ? '<div class="jrc-box"><span class="jrc-lbl">Advance received</span>' + pays.map(function (p) { return '<div class="jrc-r"><span>' + p[0] + '</span><b>' + p[1] + '</b></div>'; }).join('') + '</div>' : '') +
            (S.show_remark !== false ? '<div class="jrc-box"><span class="jrc-lbl">Remark</span>' + esc(O.rem) + '</div>' : '') + '</div>' +
            (S.show_payment !== false ? '<div class="jrc-tot"><div><span>Other charges</span><b>' + inr(O.misc) + '</b></div><div class="g"><span>Total amount</span><b>' + inr(O.total) + '</b></div><div class="p"><span>Advance</span><b>' + inr(O.paid) + '</b></div><div class="d"><span>Balance due</span><b>' + inr(bal) + '</b></div></div>' : '') + '</div>' +
            (S.show_signature !== false ? '<div class="jrc-sign"><div><i></i>Customer signature</div><div>' + (S.signature_image ? '<img class="jrc-sig-img" src="' + esc(S.signature_image) + '" alt="">' : '') + '<i></i>For ' + esc(SHOP.name) + '<br>Authorised signature</div></div>' : '') +
            '<div class="jrc-foot">This is a computer generated receipt · Thank you for your order</div></div>';
    };
})();
</script>
