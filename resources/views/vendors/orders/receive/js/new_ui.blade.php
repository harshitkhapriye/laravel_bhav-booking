<script>
/* =====================================================================
   JU Order — new UI helpers (create / edit order page)
   Only display behaviour: collapsible sections, section summaries,
   phone bill strip. It reads the old fields; it never changes order logic.
   ===================================================================== */
(function ($) {
    if (!$('.ju-order').length) return;

    /* collapsible sections */
    $(document).on('click', '.ju-order .ju-acc-h', function () {
        var acc = $(this).closest('.ju-acc'), open = !acc.hasClass('open');
        acc.toggleClass('open', open);
        $(this).attr('aria-expanded', open);
    });
    $(document).on('keydown', '.ju-order .ju-acc-h', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); }
    });
    // a field inside a closed section gets focus (e.g. validation) -> open that section
    $(document).on('focusin', '.ju-order .ju-acc-b :input', function () {
        var acc = $(this).closest('.ju-acc');
        if (!acc.hasClass('open')) acc.addClass('open').find('> .ju-acc-h').attr('aria-expanded', true);
    });
    // validation from the old code marks fields .is-invalid -> make sure they are visible
    new MutationObserver(function () {
        $('.ju-order .ju-acc:not(.open)').each(function () {
            if ($(this).find('.is-invalid').length) $(this).addClass('open').find('> .ju-acc-h').attr('aria-expanded', true);
        });
    }).observe(document.querySelector('.ju-order'), { subtree: true, attributes: true, attributeFilter: ['class'] });

    /* small summaries in section headers */
    function txt(sel) { var o = $(sel).find('option:selected'); return o.length && o.val() ? $.trim(o.text()) : ''; }
    function num(sel) { var v = String($(sel).val() || '').replace(/,/g, ''); return parseFloat(v) || 0; }
    function summaries() {
        var m = String($('#item_metal_type').val() || ''); m = m ? m.charAt(0).toUpperCase() + m.slice(1).toLowerCase() : '';
        var d = [[m, txt('#item_purity_karat')].filter(Boolean).join(' '), txt('#item_product_name') || txt('#item_jewellery_type')].filter(Boolean);
        if (!(txt('#item_product_name') || txt('#item_jewellery_type'))) d.push('no product selected');
        $('#ju_sum_details').text(d.join(' · '));
        var g = num('#item_gross_wt'), f = num('#item_fine_wt');
        $('#ju_sum_weight').text(g > 0 ? ('Gross ' + g.toFixed(3) + ' g · Fine ' + f.toFixed(3) + ' g') : 'Weight not entered yet');
    }
    $(document).on('input change', '.ju-order :input', function () { setTimeout(summaries, 0); });
    setInterval(summaries, 800);

    /* phone + desktop: bill strip when the bill box is out of view */
    var strip = $('<div class="ju-strip" aria-hidden="true">Total <b class="t">₹ 0</b> Paid <b class="g p">₹ 0</b> <span class="l">Due</span> <b class="r d">₹ 0</b></div>').appendTo('body');
    function stripSync() {
        var box = document.querySelector('.ju-order .summary-receipt');
        if (!box) return;
        var tot = num('#total_payable'), r = box.getBoundingClientRect(), vis = r.top < innerHeight && r.bottom > 0;
        var due = $('#balance_due_label').text().trim() || 'Balance Due';
        strip.find('.t').text($('#total_payable_display').text());
        strip.find('.p').text($('#advance_total_text').text());
        strip.find('.l').text(due);
        strip.find('.d').text($('#balance_due_display').text()).toggleClass('r', !/advance/i.test(due)).toggleClass('g', /advance/i.test(due));
        strip.toggleClass('show', tot > 0 && !vis && !$('#ju_acc_pay').hasClass('ju-hidden'));
    }
    $(window).on('scroll resize', stripSync);
    setInterval(stripSync, 700);
})(jQuery);
</script>

<script>
/* =====================================================================
   NEW ADDITION (pipeline design) — create / edit page extras.
   None of this changes the old order logic: it only reads the old fields,
   writes into the old cash_adv field, or clicks the old buttons.
   ===================================================================== */
(function ($) {
    if (!$('.ju-order').length) return;
    var num = function (sel) { return parseFloat(String($(sel).val() || '').replace(/,/g, '')) || 0; };
    var inr = function (n) { return '₹' + Math.round(n || 0).toLocaleString('en-IN'); };
    var isEdit = $('#is_edit_mode').val() === '1';

    /* --- phone box: mobile of the selected customer (display only) --- */
    function phoneSync() { var m = String($('#name').val() || '').match(/-\s*([+\d][\d\s]{5,})\s*$/); $('.ju-phone-in').val(m ? m[1].trim() : ''); }
    $(document).on('input change', '#name', function () { setTimeout(phoneSync, 0); });
    $(document).on('click', '.select_customer_order', function () { setTimeout(phoneSync, 0); });
    phoneSync();

    /* --- quick Advance box = old Cash Adv. field --- */
    var $cash = $('input[name="cash_adv"]'), $adv = $('.ju-adv-in');
    $adv.val($cash.val());
    // old rule stays: if no item is added yet, the old code clears cash_adv ("No payment needed!") -> the box shows the same
    $adv.on('input', function () { $cash.val($(this).val()).trigger('input'); var v = $cash.val(); if (String(v) !== String($(this).val())) $(this).val(v); });
    $cash.on('input change', function () { if (!$adv.is(':focus')) $adv.val($(this).val()); });

    /* --- item amount of the item being filled (same formula as the old running total) --- */
    function itemAmt() {
        var gross = num('#item_gross_wt'); if (gross <= 0) { $('#ju_item_amt').text('₹0'); return; }
        var net = num('#item_net_wt');
        // NEW ADDITION (myapp10): read OrderSetting making_weight_basis & amount_round
        var ordSet = window.JU_ORDER_SET || {};
        var basisWt = ordSet.making_weight_basis === 'net' ? net : gross;
        var metal = String($('#item_metal_type').val() || 'gold').toLowerCase(), karat = $('#item_purity_karat').val();
        var unit = (typeof window.getMetalRateUnit === 'function') ? (window.getMetalRateUnit(metal, karat) || 1) : 1;
        var perGram = num('#metal_rate_global') / unit, fine = num('#item_fine_wt'), qty = parseInt($('#item_qty').val()) || 1;
        var mk = num('#item_making'), lb = num('#item_labor'), type = $('#item_making_type').val(), mkTotal;
        if (type === 'per_piece') mkTotal = mk * qty + lb * qty; else if (type === 'per_gram') mkTotal = mk * basisWt * qty + lb * qty; else mkTotal = mk + lb * qty;
        var rawAmt = fine * perGram * qty + mkTotal;
        var finalAmt = String(ordSet.amount_round || '1') === '10' ? (Math.round(rawAmt / 10) * 10) : Math.round(rawAmt);
        $('#ju_item_amt').text(inr(finalAmt));
    }
    $(document).on('input change', '#item_gross_wt,#item_less_wt,#item_wastage_per,#item_wastage_percent,#item_metal_touch,#item_qty,#item_making,#item_making_type,#item_labor,#metal_rate_global,#item_purity_karat,#item_metal_type', function () { setTimeout(itemAmt, 0); });

    /* --- bill chip + Total amount box = old Total bill --- */
    setInterval(function () { var t = num('#total_payable'); $('#ju_chip_bill').text(inr(t)); $('.ju-tamt-in').val(Math.round(t).toLocaleString('en-IN')); itemAmt(); }, 500);

    /* --- Save & print: old save, then the old "Print Receipt" choice --- */
    var autoPrint = false;
    $('.ju-saveprint').on('click', function () { autoPrint = true; $('#createOrderForm').trigger('submit'); setTimeout(function () { autoPrint = false; }, 15000); });
    new MutationObserver(function () { if (!autoPrint) return; var b = document.querySelector('.swal2-confirm'); if (b && b.offsetParent) { autoPrint = false; b.click(); } }).observe(document.body, { childList: true, subtree: true });

    /* =================================================================
       Popup (embed) mode: page opened inside the board popup
       ================================================================= */
    var embed = document.documentElement.classList.contains('ju-embed');
    var DK = 'juOrderDrafts', draftId = new URLSearchParams(location.search).get('draft');
    function drGet() { try { return JSON.parse(localStorage.getItem(DK) || '[]') || []; } catch (x) { return []; } }
    function drSet(L) { try { localStorage.setItem(DK, JSON.stringify(L)); } catch (x) {} }
    function tellParent(what) { try { window.parent.postMessage({ juOrder: what }, '*'); } catch (x) {} }
    var dirty = false;
    $(document).on('input change', '#createOrderForm :input', function (e) { if (e.originalEvent) dirty = true; });
    $(document).on('click', '#add_item_btn, #urgent_badge', function (e) { if (e.originalEvent) dirty = true; });

    function draftData() {
        var f = {};
        $('#createOrderForm').find('input[name], select[name], textarea[name]').each(function () {
            if (!this.name || this.name === '_token' || this.type === 'file') return;
            f[this.name] = $(this).val();
        });
        var items = []; try { items = JSON.parse($('#items_json').val() || '[]') || []; } catch (x) {}
        return { name: String($('#name').val() || '').replace(/^[^/]*\//, '').replace(/\s*-\s*[+\d][\d\s]*$/, '') || 'No name', n: items.length, fields: f };
    }
    function saveDraft() {
        var d = draftData(), L = drGet(), id = draftId || ('d' + Date.now());
        L = L.filter(function (x) { return x.id !== id; });
        L.unshift({ id: id, at: Date.now(), name: d.name, n: d.n, fields: d.fields });
        drSet(L.slice(0, 20)); tellParent('drafts');
    }
    window.juEmbedClose = function () {
        if (!isEdit && dirty) { $('#jp-drq').addClass('jp-open'); return; }
        tellParent('close');
    };
    $(document).on('click', '#jp-drq [data-a]', function () {
        var a = $(this).data('a'); $('#jp-drq').removeClass('jp-open');
        if (a === 'back') return;
        if (a === 'save') saveDraft(); else if (draftId) { drSet(drGet().filter(function (x) { return x.id !== draftId; })); tellParent('drafts'); }
        tellParent('close');
    });
    $(document).on('click', '.ju-order .ju-x', function (e) { if (!embed) return; e.preventDefault(); window.juEmbedClose(); });
    $(document).on('keydown', function (e) { if (embed && e.key === 'Escape' && !$('.modal.show, .swal2-container').length) window.juEmbedClose(); });

    /* restore a draft (fields were filled before the old script started; here we only refresh the extras) */
    if (window.__juDraftApplied) {
        dirty = true;
        if ($('#is_urgent').val() == '1') $('#urgent_badge').addClass('active');
        if ($('#custo_id').val() && typeof window.fetchCustomerUdhar === 'function') setTimeout(function () { try { fetchCustomerUdhar($('#custo_id').val()); } catch (x) {} }, 300);
        phoneSync(); $adv.val($cash.val());
    }
})(jQuery);
</script>

<script>
/* =====================================================================
   NEW ADDITION (pipeline design, v6): create / edit page looks like the design.
   Display only. The old item rows, totals and labels are still written by the old
   scripts.blade.php; this only re-shows them the design way:
   - customer box shows only the name (the old "num/name - mobile" value stays in #name)
   - added items: count + total in the heading, ⋮ menu (clicks the old Edit / Delete buttons),
     row click = old Edit, extra lines hidden, totals without paise
   - bill box / customer balance labels in design text, bill strip under the header
   ===================================================================== */
(function ($) {
    if (!$('.ju-order').length) return;
    var inr = function (n) { return '₹' + Math.round(n || 0).toLocaleString('en-IN'); };
    var money = function (t) { var v = parseFloat(String(t || '').replace(/[^\d.\-]/g, '')); return isNaN(v) ? null : v; };
    var cap = function (t) { t = String(t || '').trim().toLowerCase(); return t.charAt(0).toUpperCase() + t.slice(1); };
    function watch(el, fn, opts) { if (!el) return; fn(); new MutationObserver(fn).observe(el, opts || { childList: true, characterData: true, subtree: true }); }

    /* ---- customer box: show only the name ---- */
    var $name = $('#name'), $nbox = $name.parent();
    var $nv = $('<span class="ju-namev" aria-hidden="true"></span>').appendTo($nbox);
    function nameView() {
        var v = String($name.val() || ''), n = v.replace(/^[^/]*\//, '').replace(/\s*-\s*[+\d][\d\s]*$/, '');
        var show = v.indexOf('/') > -1 && n && n !== v;
        $nv.text(show ? n : ''); $nbox.toggleClass('ju-has-namev', !!show);
    }
    // while the user types in the box (search), show the real value
    $(document).on('keydown input', '#name', function (e) { if (!$name.prop('readonly')) $nbox.addClass('ju-typing'); });
    $(document).on('blur', '#name', function () { $nbox.removeClass('ju-typing'); });
    $(document).on('click', '.select_customer_order', function () { $nbox.removeClass('ju-typing'); });
    $(document).on('input change', '#name', nameView);
    $(document).on('click', '.select_customer_order', function () { setTimeout(nameView, 0); });
    setInterval(nameView, 600); nameView();

    /* ---- added items ---- */
    var $card = $('#item_list_container .table-card'), $hd = $card.children('div').first();
    var $ic = $('<span class="ju-ic">0</span>'), $tot = $('<span class="ju-itot"></span>');
    $hd.children('span').first().attr('data-old', $hd.children('span').first().text()).text('Added items').after($ic);
    $hd.append($tot);
    function decorate() {
        var sum = 0, n = 0;
        $('#item_list_body > tr').each(function () {
            var $tr = $(this), td = $tr.children('td'); n++;
            if (!$tr.hasClass('ju-it')) {
                $tr.addClass('ju-it');
                // product: name without "(type)"
                var $nm = td.eq(1).children('div').first(); var t = $nm.text(); $nm.attr('title', t).text(t.replace(/\s*\([^)]*\)\s*$/, ''));
                // metal: chip, then purity, then rate (design order)
                var $chip = td.eq(2).children('.badge').first(), mt = $.trim($chip.text());
                $chip.addClass('ju-mchip ' + (/silver/i.test(mt) ? 'silver' : 'gold')).text(cap(mt));
                var $rate = td.eq(2).children('div').eq(1), $pur = td.eq(2).children('div').eq(2);
                $rate.addClass('ju-rate-l').text($rate.text().replace(/^\s*Rate:\s*/, 'Rate ').replace(/\s+\//, '/'));
                $pur.insertBefore($rate);
                // size: "—" when empty
                var $sz = td.eq(1).children('small').first(); $sz.text($sz.text().replace(/Size:\s*\|/, 'Size: — |'));
                // charges: "M: ₹<making total> | L: ₹<labour>" like the design (numbers from the same row)
                var $cs = td.eq(4).find('.d-flex > div'), lab = money(($cs.first().text().match(/L:\s*₹\s*([\d,.]+)/) || [])[1]) || 0, rm = money($cs.last().text());
                if (rm !== null) { $cs.first().text('M: ' + inr(rm - lab) + ' | L: ' + inr(lab)); $cs.last().text(inr(rm)); }
                // weight: hide the wastage line
                td.eq(3).find('.d-flex > div').each(function () { if (/^\s*Wast/.test($(this).text())) $(this).addClass('ju-hide'); });
                // total: hide "Metal: ₹" line, show rupees without paise
                var $tw = td.eq(5).find('.d-flex > div'); $tw.first().addClass('ju-hide');
                var $tv = $tw.last(); var tv = money($tv.text()); if (tv !== null) $tv.attr('data-amt', tv).text(inr(tv));
                // actions: keep the old buttons (hidden), add ⋮
                var $act = td.eq(6).children('div').first().addClass('ju-oldact');
                var locked = $act.find('button:disabled').length > 0; $tr.toggleClass('ju-locked', locked);
                td.eq(6).append('<button type="button" class="ju-itact" aria-label="Item actions">⋮</button>');
            }
            var a = parseFloat(td.eq(5).find('[data-amt]').attr('data-amt')); if (!isNaN(a)) sum += a;
        });
        $ic.text(n); $tot.text(n ? 'Total ' + inr(sum) : '');
    }
    watch(document.getElementById('item_list_body'), decorate, { childList: true });

    // ⋮ menu: Edit / Delete = the old buttons of that row
    var $menu = $('<div class="ju-itm" role="menu"></div>').appendTo('body'), menuRow = null;
    function closeMenu() { $menu.removeClass('open'); menuRow = null; }
    $(document).on('click', '.ju-order .ju-itact', function (e) {
        e.stopPropagation();
        var $tr = $(this).closest('tr'); if (menuRow === $tr[0] && $menu.hasClass('open')) return closeMenu();
        var btns = $tr.find('.ju-oldact button'), ed = btns.eq(0), del = btns.eq(1), lock = ed.is(':disabled');
        $menu.html('<button type="button" data-k="0"' + (lock ? ' disabled' : '') + '><i class="fa fa-pencil-alt"></i> ' + (ed.hasClass('text-success') ? 'Cancel edit' : 'Edit') + '</button>'
            + '<button type="button" class="del" data-k="1"' + (lock || del.css('display') === 'none' ? ' disabled' : '') + '><i class="fa fa-trash"></i> Delete</button>'
            + (lock ? '<small>' + (ed.attr('title') || 'In process with karigar') + '</small>' : ''));
        menuRow = $tr[0];
        var r = this.getBoundingClientRect(); $menu.addClass('open');
        var h = $menu.outerHeight() || 90; $menu.css({ left: Math.max(8, r.right - 150) + 'px', top: (r.bottom + h + 8 > innerHeight ? r.top - h - 4 : r.bottom + 4) + 'px' });
    });
    $menu.on('click', 'button', function () { var k = +$(this).data('k'), row = menuRow; closeMenu(); if (row) $(row).find('.ju-oldact button').eq(k).trigger('click'); });
    $(document).on('click', function (e) { if (!$(e.target).closest('.ju-itm, .ju-itact').length) closeMenu(); });
    $('.ju-order').on('scroll', closeMenu); $(window).on('scroll resize', closeMenu);
    // row click = old Edit (design: "click karke item edit karo")
    $(document).on('click', '#item_list_body > tr.ju-it', function (e) {
        if ($(e.target).closest('button, a, .ju-itact').length) return;
        var ed = $(this).find('.ju-oldact button').eq(0); if (ed.length && !ed.is(':disabled')) ed.trigger('click');
    });

    /* ---- bill box: design text, rupees without paise ---- */
    $('.summary-receipt .receipt-row > span:first-child').each(function () { $(this).text($(this).text().replace(/:\s*$/, '')); });
    ['total_payable_display', 'advance_total_text', 'balance_due_display'].forEach(function (id) {
        var el = document.getElementById(id); if (!el) return;
        watch(el, function () { var v = money(el.textContent); var t = v === null ? el.textContent : inr(Math.abs(v)); if (el.textContent !== t) el.textContent = t; });
    });
    /* ---- customer balance: design text ---- */
    $('.status-glass-pill .pill-label').contents().filter(function () { return this.nodeType === 3 && $.trim(this.nodeValue); }).each(function () { this.nodeValue = ' Customer balance'; });
    ['cash_label', 'gold_label', 'silver_label'].forEach(function (id) {
        var el = document.getElementById(id); if (!el) return;
        watch(el, function () { var t = cap(el.textContent); if (el.textContent !== t) el.textContent = t;
            $(el).next('span').toggleClass('ju-jama', /jama/i.test(t)); });
    });
    /* ---- rate label: "Gold rate" (unit stays in the box: /gm) ---- */
    var ml = document.getElementById('main_metal_label');
    watch(ml, function () { var t = cap(String(ml.textContent).replace(/\s*\(.*\)\s*$/, '')); if (ml.textContent !== t) ml.textContent = t; });

    /* ---- header chips: width = value ---- */
    setInterval(function () { $('.ju-acc-h .ju-stat .summary-input').each(function () { this.style.setProperty('width', (String(this.value).length + 0.4) + 'ch', 'important'); }); }, 500);

    /* ---- Add item button text: "Add item" / "Edit item" (the old code writes it in capitals) ---- */
    var ab = document.getElementById('add_item_btn');
    watch(ab, function () { $(ab).contents().filter(function () { return this.nodeType === 3 && /[A-Z]{3}/.test(this.nodeValue); }).each(function () { this.nodeValue = ' ' + cap(this.nodeValue); }); });

    /* ---- customer balance amounts: rupees without paise ---- */
    var cb = document.getElementById('cust_cash_bal');
    watch(cb, function () { var v = money(cb.textContent); if (v === null) return; var t = inr(v); if (cb.textContent !== t) cb.textContent = t; });

    /* ---- bill strip under the header when the bill box is out of view ---- */
    var $hs = $('<div class="ju-hstrip" aria-hidden="true"><span>Total bill<b class="t">₹0</b></span><span>Paid<b class="g p">₹0</b></span><span class="due"><em class="l" style="font-style:normal">Due</em><b class="d">₹0</b></span></div>').insertAfter('.ju-order .ju-head');
    var scroller = document.documentElement.classList.contains('ju-embed') ? document.querySelector('.ju-order') : window;
    function hstrip() {
        var box = document.querySelector('.ju-order .summary-receipt'); if (!box) return;
        var tot = parseFloat(String($('#total_payable').val() || '0').replace(/,/g, '')) || 0;
        var head = document.querySelector('.ju-order .ju-head'), hb = head.getBoundingClientRect(), r = box.getBoundingClientRect();
        var vis = r.top < innerHeight - 60 && r.bottom > hb.bottom;
        var adv = /advance/i.test($('#balance_due_label').text());
        $hs.css('top', (document.documentElement.classList.contains('ju-embed') ? head.offsetHeight : 0) + 'px');
        $hs.find('.t').text($('#total_payable_display').text()); $hs.find('.p').text($('#advance_total_text').text());
        $hs.find('.d').text($('#balance_due_display').text()); $hs.find('.l').text(adv ? 'Advance' : 'Due'); $hs.find('.due').toggleClass('adv', adv);
        $hs.toggleClass('show', tot > 0 && !vis);
    }
    $(scroller).on('scroll', hstrip); $(window).on('resize', hstrip); setInterval(hstrip, 600);
})(jQuery);
</script>

<script>
/* =====================================================================
   NEW ADDITION (pipeline design, v6b): create / edit behaves like the artifact
   - sections start closed; Order details + Item weight open when an item is being edited,
     Payment opens the first time a gross weight is typed (new order)
   - "Item amount + Add item" row shows only after weight / making / labour is typed
   - payment header chips show icon + value (old inputs stay in the form)
   - popup height follows the content (sent to the board)
   Display only: the old fields, buttons and save stay the same.
   ===================================================================== */
(function ($) {
    if (!$('.ju-order').length) return;
    var isEdit = $('#is_edit_mode').val() === '1';
    var num = function (sel) { return parseFloat(String($(sel).val() || '').replace(/,/g, '')) || 0; };
    function setOpen(id, on) { var a = $(id); a.toggleClass('open', on); a.children('.ju-acc-h').attr('aria-expanded', on); }
    ['#ju_acc_details', '#ju_acc_weight', '#ju_acc_pay'].forEach(function (id) { setOpen(id, false); });

    var W = ['#item_gross_wt', '#item_less_wt', '#item_wastage_per', '#item_wastage_percent', '#item_making', '#item_labor'];
    var payAuto = isEdit, wasEditing = false;
    function rowState() {
        var any = W.some(function (s) { return num(s) > 0; });
        var editing = $('#add_item_btn').hasClass('btn-success') || $('#item_list_body tr.bg-soft-indigo').length > 0;
        $('.ju-order .ju-addrow').toggleClass('ju-show', any || editing);
        if (editing && !wasEditing) {   // old "edit item" loaded the item into the form
            setOpen('#ju_acc_details', true); setOpen('#ju_acc_weight', true);
            var el = document.getElementById('ju_acc_details'); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        wasEditing = editing;
        if (!payAuto && num('#item_gross_wt') > 0) { payAuto = true; setOpen('#ju_acc_pay', true); }
    }
    $(document).on('input change', W.join(','), function () { setTimeout(rowState, 0); });
    setInterval(rowState, 400); rowState();
    // anything typed in a closed section's fields (e.g. product picked) keeps the old behaviour of opening it via focus

    /* payment header chips: icon + value */
    var CH = [['#total_items_display', 'fa-layer-group', function (v) { return (parseInt(v) || 0) + ' pcs'; }, ''],
              ['#total_fine_display', 'fa-check-circle', function (v) { return (parseFloat(String(v).replace(/,/g, '')) || 0).toFixed(3) + ' gm'; }, 'fine'],
              ['#total_making_charges', 'fa-hammer', function (v) { return '₹' + Math.round(parseFloat(String(v).replace(/,/g, '')) || 0).toLocaleString('en-IN'); }, '']];
    CH.forEach(function (c) {
        var $in = $(c[0]); if (!$in.length) return;
        var $v = $('<span class="ju-statv ' + c[3] + '"><i class="fa ' + c[1] + '"></i><em style="font-style:normal"></em></span>').appendTo($in.closest('.ju-stat'));
        var f = function () { $v.find('em').text(c[2]($in.val())); };
        f(); setInterval(f, 500);
    });

    /* popup: tell the board how tall the form is */
    if (document.documentElement.classList.contains('ju-embed') && window.parent !== window) {
        var shell = document.querySelector('.ju-order .ju-card-shell'), last = 0;
        var send = function () { var h = Math.ceil(shell.getBoundingClientRect().height); if (Math.abs(h - last) > 2) { last = h; try { window.parent.postMessage({ juOrder: 'h', h: h }, '*'); } catch (x) {} } };
        if (window.ResizeObserver) new ResizeObserver(send).observe(shell);
        setInterval(send, 500); send();
    }
})(jQuery);
</script>

{{-- ===================== NEW ADDITION (v8): Metal pay panel look (display only) =====================
     The old inputs carry inline "!important" pill styles (radius 20px, icon padding) that CSS can't override,
     so they are reset here once with style.setProperty. No value, id, name or handler is touched. --}}
<script>
(function () {
    function juMpLook() {
        var box = document.getElementById('metal_adv_details_dropdown');
        if (!box) return;
        box.querySelectorAll('.metal-adv-panel .premium-input').forEach(function (el) {
            el.style.setProperty('border-radius', '8px', 'important');
            el.style.setProperty('padding-left', '10px', 'important');
            el.style.setProperty('padding-right', el.matches('[id$="_adv_gross"],[id$="_adv_net"],[id$="_adv_fine"],[id$="_adv_amount"]') ? '30px' : '10px', 'important');
            el.style.setProperty('height', '32px', 'important');
            el.style.setProperty('font-size', '12.5px', 'important');
            el.style.removeProperty('border-left');
            if (el.readOnly) el.style.removeProperty('background');
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', juMpLook); else juMpLook();
})();
</script>

{{-- ===================== NEW ADDITION (v10): fields like the design =====================
     1) Customer name: "Add "name"" row in the old suggestion list (#customerlist) -> same old #custo_modal
        (replaces the old "+" button, which is commented in create.blade.php).
     2) Item remark (#item_remarks): stored on the item inside items_json as "remark", shown under the product,
        filled back on Edit. Old add / edit code is not changed (wrappers only).
     3) Online adv. "+": many online payments. OLD fields stay the submitted ones:
        online_adv = total, bank_id = first payment's bank, online_adv_list = full list (JSON) for the backend.
     ==================================================================================== --}}
<script>
(function () {
    if (!document.getElementById('createOrderForm')) return;
    var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var num = function (v) { v = parseFloat(String(v == null ? '' : v).replace(/,/g, '')); return isNaN(v) ? 0 : v; };
    var inr = function (n) { return '₹' + Math.round(n).toLocaleString('en-IN'); };

    /* ---------- 1) Add customer from the suggestions ---------- */
    var cl = document.getElementById('customerlist');
    function addRow() {
        if (!cl || $('#is_edit_mode').val() === '1') return;
        var q = $.trim($('#name').val() || ''); $(cl).find('.ju-cadd').remove();
        if (!q || $(cl).find('li.loading').length) return;
        var exact = false;
        $(cl).find('.select_customer_order').each(function () {
            var nm = String($(this).data('target') || '').replace(/^[^/]*\//, '').replace(/\s*-\s*[+\d][\d\s]*$/, '');
            if ($.trim(nm).toLowerCase() === q.toLowerCase()) exact = true;
        });
        if (exact) return;
        $(cl).append('<li class="ju-cadd"><a href="javascript:void(0)"><span class="ju-cadd-av">+</span><span class="ju-cadd-tx"><b>Add "' + esc(q) + '"</b><small>New customer · then fill mobile number</small></span></a></li>').addClass('active');
    }
    if (cl) new MutationObserver(function (m) { if (!m.some(function (r) { return [].some.call(r.addedNodes, function (n) { return n.classList && n.classList.contains('ju-cadd'); }); })) addRow(); }).observe(cl, { childList: true });
    $(document).on('mousedown', '#customerlist .ju-cadd a', function (e) {
        e.preventDefault();
        $(cl).removeClass('active');
        if (typeof window.setinputnametocustomodal === 'function') window.setinputnametocustomodal($('#name'), false);
        $('#custo_modal').modal('show');
    });

    /* ---------- 2) Item remark ---------- */
    var remEdit = null, prevIds = (window.items || (typeof items !== 'undefined' ? items : [])).map(function (i) { return i.id; });
    function itemsArr() { return typeof items !== 'undefined' ? items : []; }
    if (typeof window.editItem === 'function') {
        var oldEdit = window.editItem;
        window.editItem = function (id) {
            var r = oldEdit.apply(this, arguments);
            var it = itemsArr().find(function (i) { return i.id === id; });
            if (it && typeof editingId !== 'undefined' && editingId === id) { remEdit = id; $('#item_remarks').val(it.remark || ''); }
            return r;
        };
    }
    if (typeof window.renderItemList === 'function') {
        var oldRender = window.renderItemList;
        window.renderItemList = function () {
            var L = itemsArr(), val = $.trim($('#item_remarks').val() || '');
            var fresh = L.filter(function (i) { return prevIds.indexOf(i.id) < 0; });
            if (remEdit !== null && (typeof editingId === 'undefined' || editingId === null)) {
                var e = L.find(function (i) { return i.id === remEdit; }); if (e) e.remark = val; remEdit = null;
            } else if (fresh.length === 1 && val) fresh[0].remark = val;
            prevIds = L.map(function (i) { return i.id; });
            var r = oldRender.apply(this, arguments);
            // show the remark under the product (design: "💬 note")
            $('#item_list_body > tr').each(function (k) {
                var it = L[k]; $(this).find('.ju-irm').remove();
                if (it && it.remark) $(this).children('td').eq(1).append('<small class="ju-irm"><i class="fa fa-comment"></i> ' + esc(it.remark) + '</small>');
            });
            return r;
        };
    }

    /* ---------- footer buttons: the old resetSubmitButton() writes "Create Order" into BOTH buttons
       (.btn-premium-confirm). Put back each button's own design text after it runs (display only). ---------- */
    var $cf = $('.btn-premium-confirm'); $cf.each(function () { $(this).data('juHtml', $(this).html()); });
    if (typeof window.resetSubmitButton === 'function') {
        var oldReset = window.resetSubmitButton;
        window.resetSubmitButton = function () { var r = oldReset.apply(this, arguments); $cf.each(function () { var h = $(this).data('juHtml'); if (h) $(this).html(h); }); return r; };
    }

    /* ---------- 3) Online adv. "+" ---------- */
    var $oa = $('input[name="online_adv"]'), $ob = $('select[name="bank_id"]'), $amt = $('.ju-onl-amt'), $bk = $('.ju-onl-bank'),
        $json = $('.ju-onl-json'), $list = $('#ju_onl_list'), onl = [], self = false;
    if ($oa.length && $amt.length) {
        $oa.closest('.premium-multi-input').addClass('ju-onl-old');
        var bname = function (id) { return id ? $.trim($bk.find('option[value="' + id + '"]').text()) : ''; };
        var cur = function () { return { amt: num($amt.val()), bank: $bk.val() || '' }; };
        var all = function () { var L = onl.slice(), c = cur(); if (c.amt > 0) L.push(c); return L; };
        var render = function (fresh) {
            var L = onl, tot = all().reduce(function (a, x) { return a + x.amt; }, 0);
            $list.html(L.length ? L.map(function (x, i) {
                return '<span class="ju-olr' + (fresh && i === L.length - 1 ? ' ju-new' : '') + '"><em>' + (i + 1) + '</em><i class="fa fa-university"></i> ' + esc(bname(x.bank) || 'No bank') +
                    ' <b>' + inr(x.amt) + '</b><button type="button" class="ju-old-del" data-i="' + i + '" aria-label="Remove payment">×</button></span>';
            }).join('') + '<span class="ju-olt">Online total <b>' + inr(tot) + '</b></span>' : '');
        };
        var sync = function () {
            var L = all(), tot = L.reduce(function (a, x) { return a + x.amt; }, 0), first = (L[0] && L[0].bank) || $bk.val() || '';
            self = true;
            $oa.val(tot > 0 ? String(Math.round(tot * 100) / 100) : '').trigger('input');
            $ob.val(first).trigger('change');
            self = false;
            $json.val(L.length ? JSON.stringify(L.map(function (x) { return { amount: x.amt, bank_id: x.bank, bank: bname(x.bank) }; })) : '');
            render();
        };
        var pull = function () {                         // old fields -> new row (edit mode / draft restore)
            var list = []; try { list = JSON.parse($json.val() || '[]') || []; } catch (x) {}
            if (list.length > 1) {
                onl = list.slice(0, -1).map(function (x) { return { amt: num(x.amount), bank: String(x.bank_id || '') }; });
                var last = list[list.length - 1]; $amt.val(num(last.amount) || ''); $bk.val(String(last.bank_id || ''));
            } else { onl = []; $amt.val(num($oa.val()) > 0 ? num($oa.val()) : ''); $bk.val($ob.val() || ''); }
            render();
        };
        pull();
        $amt.on('input', sync); $bk.on('change', sync);
        $oa.on('input change', function () { if (!self) pull(); });
        $('.ju-onl-add').on('click', function () {
            var c = cur();
            if (c.amt <= 0) { $amt.addClass('ju-err').focus(); setTimeout(function () { $amt.removeClass('ju-err'); }, 900); return; }
            onl.push(c); $amt.val(''); $bk.val(''); sync(); render(true); $amt.focus();
        });
        $list.on('click', '.ju-old-del', function () { onl.splice(+$(this).data('i'), 1); sync(); });
    }
})();
</script>


{{-- ===================== NEW ADDITION (v11): apply Order setting (window.JU_ORDER_SET) on the create / edit page =====================
     Only UI defaults and checks. Missing setting = old behaviour.
       form_hidden_fields  -> hide Item weight fields (left / right columns stay in line)
       making_type, default_metal, metal_adv_type, delivery_days -> defaults for a NEW order (not edit, not draft)
       mobile_required     -> customer must have a 10-digit mobile before save
       open_receipt_after_save -> "Create order" works like "Create & print"
     ======================================================================================================== --}}
<script>
$(function () {
    var S = window.JU_ORDER_SET || {}, $f = $('#createOrderForm'); if (!$f.length) return;
    var isNew = $('#is_edit_mode').val() !== '1', isDraft = new URLSearchParams(location.search).has('draft');

    /* hidden Item weight fields */
    var FIELD = { gross: '#item_gross_wt', less: '#item_less_wt', wastage_gm: '#item_wastage_per', wastage_pct: '#item_wastage_percent', net: '#item_net_wt', fine: '#item_fine_wt', making: '#item_making', labour: '#item_labor' };
    var hide = S.form_hidden_fields || [];
    $.each(FIELD, function (k, sel) { $(sel).closest('.ju-f').toggleClass('ju-fhide', hide.indexOf(k) >= 0); });
    var vi = 0; $('#ju_acc_weight .ju-grid > .ju-f').each(function () { var shown = !$(this).hasClass('ju-fhide'); $(this).toggleClass('ju-fr', shown && vi % 2 === 1); if (shown) vi++; });

    /* defaults for a new order */
    if (isNew && !isDraft) {
        if (S.making_type && $('#item_making_type option[value="' + S.making_type + '"]').length) $('#item_making_type').val(S.making_type).trigger('change');
        if (S.default_metal && $('#item_metal_type').val() !== S.default_metal && $('#item_metal_type option[value="' + S.default_metal + '"]').length) $('#item_metal_type').val(S.default_metal).trigger('change');
        if (S.metal_adv_type && $('#metal_adv_type').val() !== S.metal_adv_type) $('#metal_adv_type').val(S.metal_adv_type).trigger('change');
        if (S.delivery_days != null) {
            var od = $('input[name="order_date"]').val(), d = od ? new Date(od + 'T00:00:00') : new Date();
            d.setDate(d.getDate() + (+S.delivery_days || 0));
            $('input[name="delivery_date"]').val(d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'));
        }
    }

    /* mobile number required (checked before the old submit handler) */
    function mobCheck(e) {
        if (S.mobile_required === false || !$('#custo_id').val()) return;           // no customer -> old "select a customer" message
        var m = String($('#name').val() || '').match(/-\s*([+\d][\d\s]{5,})\s*$/), digits = m ? m[1].replace(/\D/g, '').slice(-10) : '';
        if (digits.length < 10) {
            e.preventDefault(); e.stopImmediatePropagation();
            if (window.toastr) toastr.error('Customer mobile number is required. Add a 10-digit mobile number to this customer.');
            $('.ju-phone-in').addClass('ju-err').focus(); setTimeout(function () { $('.ju-phone-in').removeClass('ju-err'); }, 1500);
            return false;
        }
    }
    // runs FIRST (before the old submit handler) for button clicks and for $('#createOrderForm').trigger('submit')
    $f.on('submit', mobCheck);
    var jq = $._data($f[0], 'events'); if (jq && jq.submit && jq.submit.length > 1) jq.submit.unshift(jq.submit.pop());

    /* Create order -> also open the receipt */
    var cb = $('.btn-premium-confirm')[0];
    if (cb && S.open_receipt_after_save === true) cb.addEventListener('click', function (e) {
        if (!$('.ju-saveprint').length) return;
        e.preventDefault(); e.stopImmediatePropagation(); $('.ju-saveprint').trigger('click');
    }, true);
});
</script>


{{-- ===================== NEW ADDITION (v12): Item weight "Show / hide fields" inside the form =====================
     Button "⚙️ Show / hide fields" -> eye on each field -> "✓ Done" saves the hidden list to Order setting
     (form_hidden_fields, route vendor.orders.settings.field). The v11 block above already hides them on page load.
     ======================================================================================================== --}}
<script>
$(function () {
    var $acc = $('#ju_acc_weight'), $b = $('#ju_fc_b'); if (!$acc.length || !$b.length) return;
    var S = window.JU_ORDER_SET = window.JU_ORDER_SET || {};
    var FIELD = { gross: '#item_gross_wt', less: '#item_less_wt', wastage_gm: '#item_wastage_per', wastage_pct: '#item_wastage_percent', net: '#item_net_wt', fine: '#item_fine_wt', making: '#item_making', labour: '#item_labor' };
    var CSRF = $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').first().val() || '';
    var EYE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>',
        EYE_OFF = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4M6.6 6.6C3.9 8.4 2 12 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6"/></svg>';
    var edit = false, hidden = (S.form_hidden_fields || []).slice(), before = hidden.slice();
    /* NEW ADDITION (v12.1): if the save route is not added yet, keep the choice in this browser */
    var LSK = 'ju_order_form_hidden';
    if (!$b.data('save-url')) { try { var lh = JSON.parse(localStorage.getItem(LSK) || 'null'); if ($.isArray(lh)) { hidden = lh.filter(function (k) { return FIELD[k]; }); before = hidden.slice(); } } catch (x) {} }
    $.each(FIELD, function (k, sel) {
        var $l = $(sel).closest('.ju-f').attr('data-fk', k).find('> label').first();
        if ($l.length && !$l.find('.ju-eye').length) $l.prepend('<button type="button" class="ju-eye" data-fk="' + k + '" aria-label="Show or hide this field"></button>');
    });
    function apply() {
        $.each(FIELD, function (k, sel) { var $f = $(sel).closest('.ju-f'), h = hidden.indexOf(k) >= 0; $f.toggleClass('ju-fhide', h); $f.find('.ju-eye').html(h ? EYE_OFF : EYE).attr('title', h ? 'Hidden · tap to show' : 'Shown · tap to hide'); });
        var vi = 0; $('#ju_acc_weight .ju-grid > .ju-f').each(function () { var shown = !$(this).hasClass('ju-fhide') || edit; $(this).toggleClass('ju-fr', shown && vi % 2 === 1); if (shown) vi++; });
        $acc.toggleClass('ju-fc-edit', edit);
        $('#ju_fc_t').text(edit ? 'Tap the eye to hide or show a field' : '');
        $b.toggleClass('on', edit).text(edit ? '✓ Done' : '⚙️ Show / hide fields');
    }
    $acc.on('click', '.ju-eye', function (e) {
        e.preventDefault(); e.stopPropagation();
        var k = $(this).data('fk'), i = hidden.indexOf(k); if (i >= 0) hidden.splice(i, 1); else hidden.push(k); apply();
    });
    $b.on('click', function () {
        if (!edit) { edit = true; before = hidden.slice(); if (!$acc.hasClass('open')) $acc.find('.ju-acc-h').first().trigger('click'); apply(); return; }
        edit = false; apply();
        if (JSON.stringify(before.slice().sort()) === JSON.stringify(hidden.slice().sort())) return;
        S.form_hidden_fields = hidden.slice();
        var url = $b.data('save-url');
        /* OLD v12: if (!url) { if (window.toastr) toastr.info('Fields changed for this page. Ask admin to add the route vendor.orders.settings.field to save it.'); return; } */
        if (!url) { try { localStorage.setItem(LSK, JSON.stringify(hidden)); } catch (x) {} if (window.toastr) toastr.success('Item weight fields saved in this browser'); return; } // NEW ADDITION (v12.1)
        $.ajax({ url: url, method: 'POST', contentType: 'application/json', headers: { 'X-CSRF-TOKEN': CSRF }, data: JSON.stringify({ key: 'form_hidden_fields', value: hidden }) })
            .done(function (r) { if (r && r.status === 'success') { if (window.toastr) toastr.success('Item weight fields saved'); } else if (window.toastr) toastr.error((r && r.message) || 'Could not save'); })
            .fail(function (x) { if (window.toastr) toastr.error((x.responseJSON && x.responseJSON.message) || 'Could not save'); });
    });
    apply();
});
</script>

