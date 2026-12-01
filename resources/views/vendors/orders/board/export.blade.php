{{-- =====================================================================
     NEW ADDITION (v12): "PDF" and "Excel" buttons next to the board ⋮ menu.
     Click -> choose All orders / Karigar list / Billing list -> preview (fits the screen, no scrolling) -> Download.
     Data = the cards already loaded on the board (tr.jp-row[data-row] JSON of each column), so no new backend route.
     Files are made in the browser: Excel (.xlsx) with SheetJS, PDF with jsPDF + autoTable (loaded from cdnjs only on click).
     ===================================================================== --}}
<style>
.jp-root .jp-btn-del.jp-exp-btn { padding: 0 6px; height: 38px; width: auto; }
.jp-exp-ic { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 800; letter-spacing: .2px; border-radius: 7px; padding: 4px 8px 4px 6px; }
.jp-exp-ic svg { width: 13px; height: 13px; }
.jp-exp-ic.pdf { background: #FEE2E2; color: #B91C1C; } .jp-exp-ic.xlsx { background: #DCFCE7; color: #15803D; }
.jp-ex-ov { position: fixed; inset: 0; z-index: 1065; background: rgba(17,24,39,.55); display: flex; align-items: center; justify-content: center; padding: 12px; }
.jp-ex-ov[hidden] { display: none; }
body.jp-ex-open { overflow: hidden; }
.jp-ex-box { background: #fff; border-radius: 16px; width: min(440px, 100%); max-height: 92vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,.25); font-family: inherit; }
.jp-ex-box.wide { width: min(900px, 100%); background: #F3F4F6; }
.jp-ex-h { display: flex; align-items: center; gap: 10px; padding: 14px 16px; background: #fff; border-bottom: 1px solid #ECEEF2; }
.jp-ex-h h3 { margin: 0; font-size: 16px; font-weight: 800; flex: 1; }
.jp-ex-x { border: 0; background: #FFEBD7; color: #C2560A; width: 32px; height: 32px; border-radius: 10px; font-weight: 800; cursor: pointer; }
.jp-ex-b { padding: 14px 16px; overflow: hidden; display: flex; flex-direction: column; gap: 10px; }
.jp-ex-f { display: flex; justify-content: flex-end; gap: 8px; padding: 12px 16px; background: #fff; border-top: 1px solid #ECEEF2; }
.jp-ex-f button { border: 1px solid #E5E7EB; background: #fff; border-radius: 999px; padding: 9px 18px; font-size: 13px; font-weight: 800; cursor: pointer; }
.jp-ex-f .pri { background: linear-gradient(135deg, #F59E42, #F07A1A); color: #fff; border-color: #F07A1A; }
.jp-ex-f .pri:disabled { opacity: .6; }
.jp-ex-p { margin: 0; font-size: 13px; color: #6B7280; }
.jp-ex-o { display: flex; align-items: center; gap: 12px; width: 100%; border: 1px solid #ECEEF2; border-radius: 12px; background: #fff; padding: 11px 12px; cursor: pointer; text-align: left; }
.jp-ex-o:hover:not(:disabled) { border-color: #F07A1A; background: #FFF7F0; } .jp-ex-o:disabled { opacity: .5; cursor: not-allowed; }
.jp-ex-oi { width: 38px; height: 38px; flex: 0 0 38px; border-radius: 10px; background: #FFF1E4; display: grid; place-items: center; font-size: 18px; }
.jp-ex-ot { flex: 1; min-width: 0; } .jp-ex-ot b { display: block; font-size: 14px; } .jp-ex-ot small { font-size: 11.5px; color: #6B7280; }
.jp-ex-o em { font-style: normal; font-size: 11.5px; font-weight: 700; color: #6B7280; background: #F3F4F6; border-radius: 999px; padding: 3px 9px; white-space: nowrap; }
.jp-ex-go { font-size: 22px; line-height: 1; color: #F07A1A; font-weight: 700; }
.jp-ex-sum { display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid #ECEEF2; border-radius: 12px; padding: 10px 12px; flex-wrap: wrap; }
.jp-ex-file { font-size: 10.5px; font-weight: 900; border-radius: 7px; padding: 8px 7px; color: #fff; letter-spacing: .4px; } .jp-ex-file.pdf { background: #DC2626; } .jp-ex-file.xlsx { background: #15803D; }
.jp-ex-fn { flex: 1; min-width: 160px; } .jp-ex-fn b { display: block; font-size: 13px; word-break: break-all; } .jp-ex-fn small { font-size: 11.5px; color: #6B7280; }
.jp-ex-kpi { display: flex; gap: 16px; } .jp-ex-kpi div { text-align: right; } .jp-ex-kpi span { display: block; font-size: 10.5px; color: #6B7280; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; } .jp-ex-kpi b { font-size: 14px; }
.jp-ex-grn { color: #15803D; } .jp-ex-red { color: #B91C1C; } .jp-ex-mut { color: #9CA3AF; }
.jp-ex-pill { display: inline-block; font-size: 10px; font-weight: 800; color: #92400E; background: #FEF3C7; border-radius: 999px; padding: 1px 7px; }
.jp-ex-more { text-align: center; font-size: 11.5px; color: #6B7280; font-weight: 700; padding: 6px; }
.jp-ex-page-w { overflow: hidden; }
.jp-ex-page { width: 1123px; background: #fff; color: #111827; padding: 30px 34px 20px; box-shadow: 0 4px 18px rgba(0,0,0,.12); transform-origin: top left; font-size: 12px; }
.jp-ex-ph { display: flex; justify-content: space-between; gap: 16px; border-bottom: 3px solid #F07A1A; padding-bottom: 10px; margin-bottom: 12px; }
.jp-ex-ph b { display: block; font-size: 17px; color: #7A3A0C; text-transform: uppercase; } .jp-ex-ph small { display: block; color: #6B7280; font-size: 10.5px; }
.jp-ex-ph .t { text-align: right; } .jp-ex-ph .t b { color: #111827; letter-spacing: 1.5px; }
.jp-ex-tbl { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 11px; }
.jp-ex-tbl th { background: #FFF1E4; color: #7A3A0C; font-size: 9.5px; text-transform: uppercase; letter-spacing: .3px; padding: 7px 6px; border-top: 1.5px solid #F07A1A; border-bottom: 1.5px solid #F07A1A; text-align: left; line-height: 1.25; }
.jp-ex-tbl td { padding: 6px; border-bottom: 1px solid #EEF0F3; vertical-align: top; word-wrap: break-word; line-height: 1.3; }
.jp-ex-tbl tbody tr:nth-child(even) td { background: #FCFAF8; }
.jp-ex-tbl .r { text-align: right; } .jp-ex-tbl .c { text-align: center; width: 4%; }
.jp-ex-tbl tfoot td { border-top: 1.5px solid #D1D5DB; border-bottom: 0; font-weight: 700; background: #FAFAFA; }
.jp-ex-pf { text-align: center; font-size: 9.5px; color: #9CA3AF; border-top: 1px solid #EEF0F3; padding-top: 8px; margin-top: 12px; }
.jp-ex-xl { background: #fff; border: 1px solid #D1D5DB; border-radius: 10px; overflow: hidden; }
.jp-ex-xlbar { display: flex; align-items: center; gap: 8px; background: #107C41; color: #fff; padding: 7px 12px; font-size: 12px; } .jp-ex-xlbar small { margin-left: auto; opacity: .85; }
.jp-ex-xlic { width: 20px; height: 20px; border-radius: 4px; background: #fff; color: #107C41; font-weight: 900; display: grid; place-items: center; font-size: 12px; }
.jp-ex-xg { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: 11.5px; font-family: Calibri, "Segoe UI", Arial, sans-serif; }
.jp-ex-xg th { background: #F3F6F4; color: #1F2937; font-weight: 700; border: 1px solid #D9DEE3; padding: 6px; text-align: left; font-size: 10.5px; line-height: 1.25; vertical-align: bottom; }
.jp-ex-xg td { border: 1px solid #E6E9ED; padding: 5px 6px; vertical-align: top; word-wrap: break-word; line-height: 1.3; }
.jp-ex-xg .r { text-align: right; } .jp-ex-xg .c { text-align: center; color: #6B7280; background: #F8F9FA; width: 4%; }
.jp-ex-xg tfoot td { background: #F0FDF4; border-top: 2px solid #107C41; }
.jp-ex-tab { display: inline-block; border-top: 2px solid #107C41; background: #fff; padding: 4px 14px; font-size: 11.5px; font-weight: 700; color: #107C41; margin: 0 0 6px 12px; }
.jp-ex-cards { display: none; }
@media (max-width: 640px) {
    .jp-root .jp-btn-del.jp-exp-btn { height: 34px; padding: 0 4px; } .jp-exp-ic { padding: 4px 6px; font-size: 10.5px; } .jp-exp-ic svg { display: none; }
    .jp-ex-xl { display: none; } .jp-ex-cards { display: flex; flex-direction: column; gap: 8px; }
    .jp-ex-card { background: #fff; border: 1px solid #ECEEF2; border-radius: 12px; padding: 10px 12px; }
    .jp-ex-ch { display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; } .jp-ex-ch b { font-size: 12px; color: #C2560A; } .jp-ex-ch span { font-weight: 700; font-size: 13.5px; } .jp-ex-ch small { color: #6B7280; font-size: 11.5px; margin-left: auto; }
    .jp-ex-ci { font-size: 12px; color: #6B7280; margin: 2px 0 8px; }
    .jp-ex-cg { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px 10px; border-top: 1px dashed #ECEEF2; padding-top: 8px; }
    .jp-ex-cg div { font-size: 12.5px; font-weight: 600; min-width: 0; } .jp-ex-cg span { display: block; font-size: 10px; color: #6B7280; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
    .jp-ex-kpi { width: 100%; justify-content: space-between; } .jp-ex-kpi div { text-align: left; }
}
/* NEW ADDITION (v12): phone - "New order" on the left, PDF / Excel / ⋮ in the right corner of the same row */
@media (max-width: 620px) {
    .jp-root .jp-bhead { flex-wrap: wrap !important; align-items: center !important; gap: 8px !important; }
    .jp-root .jp-bhead > .jp-bh-r:first-child { flex: 0 1 auto !important; min-width: 0; }
    .jp-root .jp-bhead > .jp-bh-r:last-child { margin-left: auto; flex: 0 0 auto; gap: 6px !important; flex-wrap: nowrap; }
    .jp-root .jp-bhead > .jp-bh-r:last-child .jp-btn-del.jp-ad-dots { width: 36px; min-width: 36px; height: 34px; padding: 0; }
}
@media (max-width: 420px) { .jp-root .jp-bhead .jp-dr-btn2 { font-size: 0 !important; gap: 3px; padding: 0 8px !important; height: 34px; } .jp-root .jp-bhead .jp-dr-btn2 .jp-ic { font-size: 14px; } .jp-root .jp-bhead .jp-dr-btn2 .jp-count { font-size: 11px; } }
</style>

<div class="jp-ex-ov" id="jp-ex-ov" hidden><div class="jp-ex-box" id="jp-ex-box"></div></div>

<script>
/* this file is included in the page body, before jQuery loads at the end of the layout -> wait for jQuery */
(function juExpWait() { if (!window.jQuery) return setTimeout(juExpWait, 30); jQuery(function ($) {
    var $ov = $('#jp-ex-ov'), $box = $('#jp-ex-box'); if (!$ov.length) return;
    var LISTS = [['order', '📥', 'All orders', 'New and pending orders'], ['karigar', '🛠️', 'Karigar list', 'Orders with karigars'], ['billing', '📦', 'Billing list', 'Ready to bill and deliver']];
    var SHOP = { name: $.trim($('.jp-root').data('shop-name') || document.title.split('|')[0] || 'Order list') };
    var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var inr = function (n) { return '₹' + Math.round(n).toLocaleString('en-IN'); };
    var iso = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
    var name = function (st) { return LISTS.filter(function (x) { return x[0] === st; })[0][2]; };
    var file = function (st, f) { return name(st).toLowerCase().replace(/\s+/g, '-') + '-' + iso(new Date()) + '.' + f; };

    /* rows of one board column, from tr.jp-row[data-row] */
    function data(st) {
        var L = [];
        $('#jp-board .jp-col[data-stage="' + st + '"] tr.jp-row').each(function () {
            var r = $(this).data('row'); if (typeof r === 'string') { try { r = JSON.parse(r); } catch (e) { r = null; } }
            if (!r) return;
            var tot = +r.total || 0, paid = r.paid != null ? +r.paid : null;
            L.push({ id: r.u || ('#' + r.id), cust: r.cust || '', mob: r.mob || '', item: (r.prod || '') + (r.more ? ' +' + r.more + ' more' : ''), metal: ((r.metal || '') + ' ' + (r.purity || '')).trim(),
                gross: +r.gross || 0, fine: +r.fine || 0, dd: r.ddate || '', kar: r.kar || '', lab: +r.labour || 0, tot: tot, paid: paid, bal: r.due != null ? +r.due : (paid != null ? tot - paid : null),
                rcv: r.recv != null ? r.recv + '/' + ((+r.recv || 0) + (+r.pend || 0)) : '', pend: !tot });
        });
        var C = [{ k: 'id', h: 'Order ID', w: 9, x: 12 }, { k: 'cust', h: 'Customer', w: 14, x: 20 }, { k: 'mob', h: 'Mobile', w: 11, x: 14 }, { k: 'item', h: 'Item', w: 16, x: 26 }, { k: 'metal', h: 'Metal', w: 8, x: 10 }];
        if (st === 'order') C.push({ k: 'gross', h: 'Gross (g)', n: 'g', w: 8, x: 11 }, { k: 'fine', h: 'Fine (g)', n: 'g', w: 8, x: 11 }, { k: 'dd', h: 'Delivery', w: 9, x: 13 }, { k: 'tot', h: 'Total (₹)', n: 'r', w: 9, x: 12 }, { k: 'paid', h: 'Advance (₹)', n: 'r', w: 9, x: 12 }, { k: 'bal', h: 'Balance (₹)', n: 'r', w: 9, x: 12 });
        if (st === 'karigar') C.push({ k: 'kar', h: 'Karigar', w: 11, x: 16 }, { k: 'fine', h: 'Fine (g)', n: 'g', w: 8, x: 11 }, { k: 'rcv', h: 'Received', w: 7, x: 10 }, { k: 'dd', h: 'Delivery', w: 9, x: 13 }, { k: 'tot', h: 'Total (₹)', n: 'r', w: 9, x: 12 });
        if (st === 'billing') C.push({ k: 'kar', h: 'Karigar', w: 11, x: 16 }, { k: 'fine', h: 'Fine (g)', n: 'g', w: 8, x: 11 }, { k: 'lab', h: 'Labour (₹)', n: 'r', w: 8, x: 11 }, { k: 'dd', h: 'Delivery', w: 9, x: 13 }, { k: 'tot', h: 'Total (₹)', n: 'r', w: 9, x: 12 });
        var sw = C.reduce(function (a, c) { return a + c.w; }, 0); C.forEach(function (c) { c.w = +(c.w * 96 / sw).toFixed(2); });
        var sum = function (k) { return L.reduce(function (a, r) { return a + (+r[k] || 0); }, 0); };
        var hasPaid = L.some(function (r) { return r.paid != null; });
        return { L: L, C: C, T: { tot: sum('tot'), paid: hasPaid ? sum('paid') : null, bal: hasPaid ? L.reduce(function (a, r) { return a + Math.max(0, +r.bal || 0); }, 0) : null, gross: sum('gross'), fine: sum('fine'), lab: sum('lab') } };
    }
    function txt(c, r) { var v = r[c.k];
        if (c.k === 'bal') return r.pend ? 'At billing' : v == null ? '' : v < 0 ? 'Extra ' + Math.round(-v) : Math.round(v);
        if (c.k === 'tot' && r.pend) return 'Pending';
        if (c.n === 'g') return v ? +(+v).toFixed(3) : ''; if (c.n === 'r') return v ? Math.round(v) : ''; return v || ''; }
    function cell(c, r) { var v = r[c.k];
        if (c.k === 'bal') return r.pend ? '<span class="jp-ex-mut">At billing</span>' : v == null ? '' : v < 0 ? '<span class="jp-ex-grn">Extra ' + inr(-v) + '</span>' : v ? '<b class="jp-ex-red">' + inr(v) + '</b>' : '<span class="jp-ex-grn">Paid</span>';
        if (c.k === 'tot' && r.pend) return '<span class="jp-ex-pill">Pending</span>';
        if (c.k === 'paid') return v ? '<span class="jp-ex-grn">' + inr(v) + '</span>' : '<span class="jp-ex-mut">—</span>';
        if (c.n === 'g') return v ? (+v).toFixed(3) : '<span class="jp-ex-mut">—</span>';
        if (c.n === 'r') return v ? inr(v) : '<span class="jp-ex-mut">—</span>';
        if (c.k === 'id') return '<b>' + esc(v) + '</b>';
        return v ? esc(v) : '<span class="jp-ex-mut">—</span>'; }
    function foot(c, D) { var T = D.T;
        if (c.k === 'id') return '<b>Total · ' + D.L.length + '</b>'; if (c.k === 'tot') return '<b>' + inr(T.tot) + '</b>';
        if (c.k === 'paid' && T.paid != null) return '<b>' + inr(T.paid) + '</b>'; if (c.k === 'bal' && T.bal != null) return '<b class="jp-ex-red">' + inr(T.bal) + '</b>';
        if (c.k === 'gross' || c.k === 'fine') return '<b>' + T[c.k].toFixed(3) + '</b>'; if (c.k === 'lab') return '<b>' + inr(T.lab) + '</b>'; return ''; }

    function open(html, wide) { $box.toggleClass('wide', !!wide).html(html); $ov.prop('hidden', false); $('body').addClass('jp-ex-open'); }
    function close() { $ov.prop('hidden', true); $('body').removeClass('jp-ex-open'); }
    var H = function (t) { return '<div class="jp-ex-h"><h3>' + t + '</h3><button type="button" class="jp-ex-x" aria-label="Close">✕</button></div>'; };

    function chooser(fmt) {
        var pdf = fmt === 'pdf';
        open(H(pdf ? 'Download PDF' : 'Download Excel') + '<div class="jp-ex-b"><p class="jp-ex-p">Choose the list you want as ' + (pdf ? 'a PDF' : 'an Excel sheet') + '.</p>' +
            LISTS.map(function (x) { var n = data(x[0]).L.length;
                return '<button type="button" class="jp-ex-o" data-fmt="' + fmt + '" data-st="' + x[0] + '"' + (n ? '' : ' disabled') + '><span class="jp-ex-oi">' + x[1] + '</span><span class="jp-ex-ot"><b>' + x[2] + '</b><small>' + (n ? x[3] : 'No orders in this list') + '</small></span><em>' + n + ' ' + (n === 1 ? 'order' : 'orders') + '</em><span class="jp-ex-go">›</span></button>'; }).join('') +
            '</div><div class="jp-ex-f"><button type="button" class="jp-ex-x2">Cancel</button></div>');
    }
    function fitPage() {
        var $w = $box.find('.jp-ex-page-w'), w = $w[0], d = w && w.querySelector('.jp-ex-page'); if (!d) return;
        d.style.transform = 'none'; var ws = Math.min(1, w.clientWidth / d.offsetWidth), used = $box[0].scrollHeight - w.offsetHeight;
        var hs = Math.max(200, innerHeight * 0.92 - used - 4) / d.offsetHeight, sc = Math.min(ws, hs);
        d.style.transform = 'scale(' + sc + ')'; d.style.marginLeft = Math.max(0, (w.clientWidth - d.offsetWidth * sc) / 2) + 'px'; w.style.height = Math.ceil(d.offsetHeight * sc) + 'px';
        return sc < ws * 0.92;
    }
    function preview(fmt, st) {
        var D = data(st), pdf = fmt === 'pdf', f = file(st, fmt), today = new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
        var phone = innerWidth <= 640, max = phone && !pdf ? 4 : 12, show = D.L.slice(0, max), more = D.L.length - show.length;
        var sum = '<div class="jp-ex-sum"><span class="jp-ex-file ' + fmt + '">' + (pdf ? 'PDF' : 'XLSX') + '</span><div class="jp-ex-fn"><b>' + f + '</b><small>' + D.L.length + ' orders · ' + D.C.length + ' columns' + (pdf ? ' · A4 landscape' : ' · 1 sheet') + '</small></div>' +
            '<div class="jp-ex-kpi"><div><span>Total</span><b>' + inr(D.T.tot) + '</b></div>' + (D.T.paid != null ? '<div><span>Advance</span><b class="jp-ex-grn">' + inr(D.T.paid) + '</b></div><div><span>Balance</span><b class="jp-ex-red">' + inr(D.T.bal) + '</b></div>' : '') + '</div></div>';
        var tbl = function (cls) { return '<table class="' + cls + '"><colgroup><col style="width:4%">' + D.C.map(function (c) { return '<col style="width:' + c.w + '%">'; }).join('') + '</colgroup><thead><tr><th class="c">#</th>' + D.C.map(function (c) { return '<th class="' + (c.n ? 'r' : '') + '">' + c.h + '</th>'; }).join('') + '</tr></thead><tbody>' +
            show.map(function (r, i) { return '<tr><td class="c">' + (i + 1) + '</td>' + D.C.map(function (c) { return '<td class="' + (c.n ? 'r' : '') + '">' + cell(c, r) + '</td>'; }).join('') + '</tr>'; }).join('') +
            '</tbody><tfoot><tr><td></td>' + D.C.map(function (c) { return '<td class="' + (c.n ? 'r' : '') + '">' + foot(c, D) + '</td>'; }).join('') + '</tr></tfoot></table>'; };
        var moreH = function (n) { return n > 0 ? '<div class="jp-ex-more">+ ' + n + ' more ' + (n === 1 ? 'order' : 'orders') + ' in the downloaded file</div>' : ''; };
        var body = pdf
            ? '<div class="jp-ex-page-w"><div class="jp-ex-page"><div class="jp-ex-ph"><div><b>' + esc(SHOP.name) + '</b><small>' + name(st) + ' · ' + D.L.length + ' orders</small></div><div class="t"><b>' + name(st).toUpperCase() + '</b><small>' + today + '</small></div></div>' + tbl('jp-ex-tbl') + moreH(more) + '<div class="jp-ex-pf">' + esc(SHOP.name) + ' · ' + name(st) + ' · Page 1</div></div></div>'
            : '<div class="jp-ex-xl"><div class="jp-ex-xlbar"><span class="jp-ex-xlic">X</span><b>' + f + '</b><small>Sheet: ' + name(st) + '</small></div>' + tbl('jp-ex-xg') + moreH(more) + '<div class="jp-ex-tab">' + name(st) + '</div></div>' +
              '<div class="jp-ex-cards">' + show.map(function (r) { return '<div class="jp-ex-card"><div class="jp-ex-ch"><b>' + esc(r.id) + '</b><span>' + esc(r.cust) + '</span>' + (r.mob ? '<small>' + esc(r.mob) + '</small>' : '') + '</div><div class="jp-ex-ci">' + esc(r.item) + ' · ' + esc(r.metal) + (r.kar ? ' · 🛠️ ' + esc(r.kar) : '') + '</div><div class="jp-ex-cg">' + D.C.filter(function (c) { return c.n; }).map(function (c) { return '<div><span>' + c.h + '</span>' + cell(c, r) + '</div>'; }).join('') + '</div></div>'; }).join('') + moreH(more) + '</div>';
        open(H((pdf ? 'PDF' : 'Excel') + ' · ' + name(st)) + '<div class="jp-ex-b">' + sum + body + '</div><div class="jp-ex-f"><button type="button" class="jp-ex-back" data-fmt="' + fmt + '">← Back</button><button type="button" class="pri jp-ex-dl" data-fmt="' + fmt + '" data-st="' + st + '">⬇ Download ' + (pdf ? 'PDF' : 'Excel') + '</button></div>', true);
        // drop preview rows until it fits the screen (the file always has every row)
        setTimeout(function () {
            var over = function () { return pdf ? fitPage() : $box[0].scrollHeight > $box[0].clientHeight + 1; }, sel = pdf ? '.jp-ex-tbl tbody tr' : phone ? '.jp-ex-card' : '.jp-ex-xg tbody tr';
            var rows = $box.find(sel).get();
            while (rows.length > 2 && over()) { $(rows.pop()).remove(); $box.find('.jp-ex-more').remove(); var n = D.L.length - rows.length; $(pdf ? '.jp-ex-tbl' : phone ? '.jp-ex-cards .jp-ex-card:last' : '.jp-ex-xg', $box).last().after(moreH(n)); }
            if (pdf) fitPage();
        }, 0);
    }
    var loaded = {};
    function load(src) { return loaded[src] || (loaded[src] = $.Deferred(function (d) { var s = document.createElement('script'); s.src = src; s.onload = d.resolve; s.onerror = function () { delete loaded[src]; d.reject(); }; document.head.appendChild(s); }).promise()); }
    function save(blob, fname) { var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = fname; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 800); if (window.toastr) toastr.success(fname + ' downloaded'); }
    function download(fmt, st, $btn) {
        var D = data(st), f = file(st, fmt), done = function () { $btn.prop('disabled', false).text('⬇ Download ' + (fmt === 'pdf' ? 'PDF' : 'Excel')); },
            fail = function () { done(); if (window.toastr) toastr.error('Could not prepare the file. Check the internet and try again.'); };
        $btn.prop('disabled', true).text('Preparing…');
        var head = ['#'].concat(D.C.map(function (c) { return c.h; })), rows = D.L.map(function (r, i) { return [i + 1].concat(D.C.map(function (c) { return txt(c, r); })); });
        var foot = ['', 'Total'].concat(D.C.slice(1).map(function (c) { var T = D.T; return c.k === 'tot' ? T.tot : c.k === 'paid' ? (T.paid == null ? '' : T.paid) : c.k === 'bal' ? (T.bal == null ? '' : T.bal) : (c.k === 'gross' || c.k === 'fine') ? +T[c.k].toFixed(3) : c.k === 'lab' ? T.lab : ''; }));
        if (fmt === 'xlsx') {
            load('https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js').then(function () {
                try {
                    var aoa = [[SHOP.name + ' - ' + name(st)], ['Downloaded ' + new Date().toLocaleDateString('en-IN') + ' · ' + D.L.length + ' orders'], [], head].concat(rows, [foot]);
                    var ws = XLSX.utils.aoa_to_sheet(aoa); ws['!cols'] = [{ wch: 5 }].concat(D.C.map(function (c) { return { wch: c.x }; }));
                    ws['!merges'] = [{ s: { r: 0, c: 0 }, e: { r: 0, c: head.length - 1 } }, { s: { r: 1, c: 0 }, e: { r: 1, c: head.length - 1 } }];
                    ws['!autofilter'] = { ref: XLSX.utils.encode_range({ s: { r: 3, c: 0 }, e: { r: 3 + rows.length, c: head.length - 1 } }) };
                    var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, name(st).slice(0, 31));
                    save(new Blob([XLSX.write(wb, { bookType: 'xlsx', type: 'array' })], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }), f); done();
                } catch (e) { fail(); }
            }, fail);
        } else {
            load('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js').then(function () { return load('https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js'); }).then(function () {
                try {
                    var d = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a4' }), W = d.internal.pageSize.getWidth(), rs = function (v) { return String(v).replace(/₹/g, 'Rs '); };
                    d.setFont('helvetica', 'bold'); d.setFontSize(15); d.setTextColor(122, 58, 12); d.text(SHOP.name, 36, 40);
                    d.setFontSize(13); d.setTextColor(20); d.text(name(st).toUpperCase(), W - 36, 40, { align: 'right' });
                    d.setFont('helvetica', 'normal'); d.setFontSize(9); d.setTextColor(90); d.text(D.L.length + ' orders  |  ' + new Date().toLocaleDateString('en-IN'), W - 36, 54, { align: 'right' });
                    d.setDrawColor(240, 122, 26); d.setLineWidth(2); d.line(36, 64, W - 36, 64);
                    var cs = { 0: { cellWidth: 22, halign: 'center' } }; D.C.forEach(function (c, i) { if (c.n) cs[i + 1] = { halign: 'right' }; });
                    var fmtN = function (c, v) { return c.n === 'r' && typeof v === 'number' ? v.toLocaleString('en-IN') : rs(v); };
                    d.autoTable({ startY: 76, margin: { left: 36, right: 36 }, head: [head.map(rs)], body: D.L.map(function (r, i) { return [i + 1].concat(D.C.map(function (c) { return fmtN(c, txt(c, r)); })); }),
                        foot: [foot.map(function (v, i) { return i > 1 && typeof v === 'number' ? v.toLocaleString('en-IN') : v; })],
                        styles: { fontSize: 8, cellPadding: 5, overflow: 'linebreak', valign: 'middle' }, headStyles: { fillColor: [255, 241, 228], textColor: [122, 58, 12], fontStyle: 'bold' },
                        footStyles: { fillColor: [250, 250, 250], textColor: 20, fontStyle: 'bold' }, alternateRowStyles: { fillColor: [252, 250, 248] }, columnStyles: cs,
                        didDrawPage: function () { d.setFontSize(8); d.setTextColor(150); d.text(SHOP.name + '  |  ' + name(st) + '  |  Page ' + d.internal.getNumberOfPages(), W / 2, d.internal.pageSize.getHeight() - 18, { align: 'center' }); } });
                    save(d.output('blob'), f); done();
                } catch (e) { fail(); }
            }, fail);
        }
    }

    $(document).on('click', '.jp-exp-btn', function () { chooser($(this).data('fmt')); });
    $box.on('click', '.jp-ex-o', function () { preview($(this).data('fmt'), $(this).data('st')); });
    $box.on('click', '.jp-ex-back', function () { chooser($(this).data('fmt')); });
    $box.on('click', '.jp-ex-dl', function () { download($(this).data('fmt'), $(this).data('st'), $(this)); });
    $box.on('click', '.jp-ex-x, .jp-ex-x2', close);
    $ov.on('click', function (e) { if (e.target === this) close(); });
    $(document).on('keydown', function (e) { if (e.key === 'Escape' && !$ov.prop('hidden')) close(); });
    window.JP_EXPORT = { data: data, chooser: chooser, preview: preview }; // for testing
}); })();
</script>
