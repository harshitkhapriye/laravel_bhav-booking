{{-- NEW ADDITION (v11): Order setting page script. Reads the controls by data-key, saves with one AJAX call. --}}
<script>
$(function () {
    var $root = $('#jos-root'); if (!$root.length) return;
    var saved = $root.data('settings') || {}, cur = JSON.parse(JSON.stringify(saved));
    /* NEW ADDITION (v12.1): settings the server does not know yet (old backend) are kept in this browser (localStorage) */
    var LOCAL_KEYS = $root.data('local-keys') || [], SKIP_KEYS = $root.data('skip-keys') || [], LS = 'ju_order_set_local';
    var lsGet = function () { try { return JSON.parse(localStorage.getItem(LS) || '{}') || {}; } catch (x) { return {}; } };
    var lsSet = function (o) { try { localStorage.setItem(LS, JSON.stringify(o)); return true; } catch (x) { return false; } };
    (function () { var L = lsGet(); LOCAL_KEYS.forEach(function (k) { if (k in L) saved[k] = L[k]; }); cur = JSON.parse(JSON.stringify(saved)); })();
    var CSRF = $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').first().val() || '';
    var COLS = {}; $root.find('[data-key="print_columns"] .jos-sw').each(function () { COLS[$(this).data('val')] = $(this).closest('.jos-row').find('.jos-tx b').text(); });
    var SAMPLE = { item: 'Ladies ring', purity: '22K', qty: 1, size: '14', gross: '6.200 g', less: '0.150 g', net: '6.050 g', wastage: '2.00%', fine: '5.657 g', making: '₹2,723', labour: '₹300', remark: 'Hallmark needed', amount: '₹86,445' };
    var same = function (a, b) { return JSON.stringify(a) === JSON.stringify(b); };
    var toast = function (t, m) { if (window.toastr) toastr[t](m); };

    function setSw($b, on) { $b.toggleClass('on', on).attr('aria-checked', on ? 'true' : 'false').find('em').text(on ? $b.data('on') : $b.data('off')); }
    function draw() {                                  // values -> controls
        $root.find('[data-key]').each(function () {
            var $w = $(this), k = $w.data('key'), t = $w.data('type'), v = cur[k];
            if (t === 'bool') setSw($w.find('.jos-sw'), !!v);
            else if (t === 'select') $w.find('select').val(String(v));
            else if (t === 'number') $w.find('input').val(v);
            else if (t === 'text') $w.find('input').val(v);
            else if (t === 'cards') $w.find('.jos-card').each(function () { $(this).toggleClass('on', String($(this).data('val')) === String(v)); });
            else if (t === 'multi') { var inv = +$w.data('invert') === 1, L = v || []; $w.find('.jos-sw').each(function () { var has = L.indexOf(String($(this).data('val'))) >= 0; setSw($(this), inv ? !has : has); }); }
            else if (t === 'image') drawImg($w, k, v);                                           // NEW ADDITION (v12)
            else if (t === 'range') { $w.find('input').val(v); $w.find('.jos-op-v').text((v || 0) + '%'); } // NEW ADDITION (v12)
        });
        drawExtra();                                                                              // NEW ADDITION (v12)
        var n = (cur.print_columns || []).length, all = Object.keys(COLS).length;
        $root.find('[data-count="print_columns"]').text(n + ' selected');
        $root.find('[data-count-label="print_columns"]').text(n + ' of ' + all + ' columns on · up to ' + ($root.find('[data-key="print_columns"]').data('max') || all)); // v12: was n + ' of ' + all + ' on' 
        var C = cur.print_columns || [];
        $root.find('.jos-prev-t').html(C.length ? '<table><thead><tr><th>#</th>' + C.map(function (k) { return '<th>' + COLS[k] + '</th>'; }).join('') + '</tr></thead><tbody><tr><td>1</td>' + C.map(function (k) { return '<td>' + SAMPLE[k] + '</td>'; }).join('') + '</tr></tbody></table>' : '<p style="margin:0;font-size:12px;color:#6B7280">No columns selected. The receipt will show only the totals.</p>');
        var dirty = !same(cur, saved);
        $('#jos-bar').toggleClass('dirty', dirty); $('#jos-bar-t').text(dirty ? 'You have unsaved changes' : 'All changes saved');
    }
    // controls -> values
    $root.on('click', '.jos-one .jos-sw', function () { var k = $(this).closest('[data-key]').data('key'); cur[k] = !cur[k]; draw(); });
    $root.on('change', '.jos-one select', function () { cur[$(this).closest('[data-key]').data('key')] = this.value; draw(); });
    $root.on('input', '.jos-one input', function () { var $w = $(this).closest('[data-key]'); if ($w.data('type') === 'mpin') return; cur[$w.data('key')] = $w.data('type') === 'number' ? (parseInt(this.value, 10) || 0) : this.value; draw(); });
    // NEW ADDITION (myapp10): mark bar dirty when M-PIN inputs are typed
    $root.on('input', '.jos-mpin-wrap input', function () {
        var hasNew = ($('.jos-mpin-new').val() || '').trim() !== '';
        $('#jos-bar').toggleClass('dirty', hasNew || !same(cur, saved));
        $('#jos-bar-t').text((hasNew || !same(cur, saved)) ? 'You have unsaved changes' : 'All changes saved');
    });
    $root.on('click', '.jos-card', function () { cur[$(this).closest('[data-key]').data('key')] = String($(this).data('val')); draw(); });
    $root.on('click', '.jos-multi .jos-sw', function () {
        var $w = $(this).closest('[data-key]'), k = $w.data('key'), v = String($(this).data('val')), L = (cur[k] || []).slice(), i = L.indexOf(v), max = +$w.data('max') || 0;
        if (i >= 0) L.splice(i, 1);
        else { if (max && +$w.data('invert') !== 1 && L.length >= max) return toast('warning', 'Maximum ' + max + ' columns on the receipt'); L.push(v); }
        var order = $w.find('.jos-sw').map(function () { return String($(this).data('val')); }).get();
        L.sort(function (a, b) { return order.indexOf(a) - order.indexOf(b); });
        cur[k] = L; draw();
    });
    $root.on('click', '.jos-quick [data-preset]', function () { cur[$(this).closest('[data-key]').data('key')] = $(this).data('preset') || []; draw(); });
    // categories
    $root.on('click', '.jos-cat', function () {
        var c = $(this).data('cat'); $root.find('.jos-cat').removeClass('on'); $(this).addClass('on');
        $root.find('.jos-panel').attr('hidden', true).filter('[data-panel="' + c + '"]').removeAttr('hidden');
        try { history.replaceState(null, '', '#' + c); } catch (x) {}
    });
    if (location.hash) $root.find('.jos-cat[data-cat="' + location.hash.slice(1) + '"]').trigger('click');
    /* OLD v11 preview hook (replaced in v12 by the built-in preview below, the event is still fired)
    // preview hook (senior connects the existing receipt preview)
    $('#jos-preview').on('click', function () {
        var ev = $.Event('ju:order-settings:preview'); $(document).trigger(ev, [JSON.parse(JSON.stringify(cur))]);
        var evs = $._data(document, 'events') || {};
        if (!ev.isDefaultPrevented() && !evs['ju:order-settings:preview']) toast('info', 'Receipt preview will open here.');
    });
    */
    // save / discard
    $('#jos-discard').on('click', function () { cur = JSON.parse(JSON.stringify(saved)); draw(); toast('info', 'Changes discarded'); });
    /* OLD v11 save (replaced in v12.1: it also sent keys that belong to the order form, and lost keys an old backend does not know)
    $('#jos-save').on('click', function () {
        var $b = $(this); if ($b.prop('disabled')) return; $b.prop('disabled', true);
        $.ajax({ url: $root.data('save-url'), method: 'POST', contentType: 'application/json', headers: { 'X-CSRF-TOKEN': CSRF }, data: JSON.stringify({ settings: cur }) })
            .done(function (res) { if (res && res.status === 'success') { saved = res.settings || cur; cur = JSON.parse(JSON.stringify(saved)); draw(); toast('success', res.message || 'Settings saved'); } else toast('error', (res && res.message) || 'Could not save settings'); })
            .fail(function (x) { toast('error', (x.responseJSON && x.responseJSON.message) || 'Could not save settings'); })
            .always(function () { $b.prop('disabled', false); });
    });
    */
    /* NEW ADDITION (v12.1): save -> server; keys the server does not return are kept in this browser */
    $('#jos-save').on('click', function () {
        var $b = $(this); if ($b.prop('disabled')) return; $b.prop('disabled', true);
        var send = {}; Object.keys(cur).forEach(function (k) { if (SKIP_KEYS.indexOf(k) < 0 && LOCAL_KEYS.indexOf(k) < 0 && k !== 'delete_mpin') send[k] = cur[k]; });
        // NEW ADDITION (myapp10): include M-PIN change fields only when a new M-PIN is entered
        var newPin = ($('.jos-mpin-new').val() || '').trim();
        if (newPin !== '') {
            send.delete_mpin = newPin;
            send.delete_mpin_confirmation = ($('.jos-mpin-conf').val() || '').trim();
            var curPin = ($('.jos-mpin-cur').val() || '').trim();
            if (curPin !== '') send.current_mpin = curPin;
        }
        $.ajax({ url: $root.data('save-url'), method: 'POST', contentType: 'application/json', headers: { 'X-CSRF-TOKEN': CSRF }, data: JSON.stringify({ settings: send }) })
            .done(function (res) {
                if (!(res && res.status === 'success')) return toast('error', (res && res.message) || 'Could not save settings');
                $('.jos-mpin-wrap input').val('');
                if (typeof res.mpin_is_set === 'boolean') {
                    $('#jos-mpin-status').toggleClass('badge-success', res.mpin_is_set).toggleClass('badge-secondary', !res.mpin_is_set).text(res.mpin_is_set ? 'M-PIN is set' : 'M-PIN not set (default in use)');
                    $('#jos-mpin-cur-wrap').toggle(res.mpin_is_set);
                }
                var srv = res.settings || {}, L = lsGet(), local = [];
                Object.keys(cur).forEach(function (k) { if (SKIP_KEYS.indexOf(k) < 0 && !(k in srv)) { L[k] = cur[k]; local.push(k); } });
                if (local.length && !lsSet(L)) toast('warning', 'Images are too big to keep in this browser. Use smaller images.');
                saved = $.extend({}, saved, srv); local.forEach(function (k) { saved[k] = cur[k]; });
                cur = JSON.parse(JSON.stringify(saved)); draw();
                toast('success', res.message || 'Settings saved');
                if (local.length) toast('info', 'Logo and branding saved in this browser. Update the backend files to save it for everyone.');
            })
            .fail(function (x) { toast('error', (x.responseJSON && x.responseJSON.message) || 'Could not save settings'); })
            .always(function () { $b.prop('disabled', false); });
    });
    window.addEventListener('beforeunload', function (e) { if (!same(cur, saved)) { e.preventDefault(); e.returnValue = ''; } });

    /* ===================== NEW ADDITION (v12) ===================== */
    var DEMO = window.JOS_DEMO || {}, escA = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    // demo chips for every image card
    $root.find('.jos-img').each(function () {
        var k = $(this).data('key'), $d = $(this).find('.jos-demo');
        (DEMO[k] || []).forEach(function (x, i) { $d.append('<button type="button" data-i="' + i + '" title="' + escA(x[0]) + '"><img src="' + escA(x[1]) + '" alt=""><em>' + escA(x[0]) + '</em></button>'); });
        if (!(DEMO[k] || []).length) $d.remove();
    });
    function drawImg($w, k, v) {
        var demo = (DEMO[k] || []).filter(function (x) { return x[1] === v; })[0];
        $w.find('.jos-file').toggleClass('has', !!v);
        $w.find('.jos-fn').text(v ? (demo ? 'Demo: ' + demo[0] : (String(v).indexOf('data:') === 0 ? 'New image (press Save settings)' : 'Image added')) : $w.data('ph'));
        $w.find('.jos-img-prev').prop('hidden', !v).find('img').attr('src', v || '');
        $w.find('.jos-demo button').each(function () { $(this).toggleClass('on', !!demo && (DEMO[k] || [])[+$(this).data('i')] === demo); });
    }
    function wcount(t) { return String(t || '').trim().split(/\s+/).filter(Boolean).length; }
    function drawExtra() {
        var $t = $root.find('[data-key="shop_tagline"]'), mw = +$t.data('max-words') || 0, n = wcount(cur.shop_tagline);
        $t.find('.jos-wc').text(n + ' / ' + mw + ' words').toggleClass('full', mw && n >= mw);
        var $wm = $('#jos-wm-box');
        if ($wm.length) $wm.html(cur.watermark_image ? '<div class="jos-wm-page"><i></i><i class="s"></i><i></i><i></i><i class="s"></i><i></i><img src="' + escA(cur.watermark_image) + '" alt="" style="opacity:' + (Math.max(1, +cur.watermark_opacity || 6) / 100) + '"></div>' : '<div class="jos-wm-none"><i class="fa fa-info-circle"></i> No watermark added yet</div>');
        live();
    }
    // live preview beside the settings (sample order, same design as the real receipt)
    function fitDoc($wrap, mode) {
        var w = $wrap[0], d = w && w.querySelector('.jrc'); if (!d) return;
        d.style.transform = 'none'; d.style.marginLeft = '0';
        var sc = Math.min(1, w.clientWidth / d.offsetWidth);
        if (mode === 'page') sc = Math.min(sc, Math.max(220, (mode === 'page' && $wrap.closest('.jos-pv').length ? innerHeight * 0.9 - 130 : innerHeight - 220)) / d.offsetHeight);
        if (mode === 'live') sc = Math.min(sc, (innerWidth > 900 ? Math.max(320, innerHeight - 220) : 560) / d.offsetHeight);
        d.style.transformOrigin = 'top left'; d.style.transform = 'scale(' + sc + ')';
        d.style.marginLeft = Math.max(0, (w.clientWidth - d.offsetWidth * sc) / 2) + 'px';
        w.style.height = Math.ceil(d.offsetHeight * sc) + 'px';
    }
    var liveT;
    function live() {
        if (!window.JOS_RECEIPT) return;
        clearTimeout(liveT);
        liveT = setTimeout(function () {
            $root.find('.jos-panel:not([hidden]) .jos-live-in').each(function () { this.innerHTML = window.JOS_RECEIPT(cur); fitDoc($(this).parent(), 'live'); });
            if (!$('#jos-pv').prop('hidden')) openPv(true);
        }, 60);
    }
    $(window).on('resize', function () { live(); });
    $root.on('click', '.jos-cat', function () { live(); });
    // dropdown sections (Receipt details / Print columns)
    $root.on('click', '.jos-acc-h', function () { var $a = $(this).closest('.jos-acc').toggleClass('open'); $(this).attr('aria-expanded', $a.hasClass('open') ? 'true' : 'false'); });
    // images: Browse / demo / remove
    $root.on('change', '.jos-img input[type=file]', function () {
        var inp = this, f = inp.files && inp.files[0], $w = $(inp).closest('[data-key]'), k = $w.data('key'), maxKb = +$w.data('max-kb') || 1024;
        if (!f) return;
        if (!/^image\/(png|jpe?g|svg\+xml|webp)$/.test(f.type)) { inp.value = ''; return toast('warning', 'Choose a PNG, JPG, SVG or WEBP image'); }
        if (f.size > maxKb * 1024) { inp.value = ''; return toast('warning', 'Image is too large. Keep it under ' + maxKb + ' KB'); }
        var r = new FileReader(); r.onload = function () { cur[k] = r.result; inp.value = ''; draw(); toast('info', 'Image added. Press Save settings to keep it.'); }; r.readAsDataURL(f);
    });
    $root.on('click', '.jos-demo button', function () { var $w = $(this).closest('[data-key]'), k = $w.data('key'); cur[k] = (DEMO[k] || [])[+$(this).data('i')][1]; draw(); });
    $root.on('click', '.jos-img-rm', function () { cur[$(this).closest('[data-key]').data('key')] = ''; draw(); });
    $root.on('input', '.jos-op input', function () { cur.watermark_opacity = +this.value; draw(); });
    $root.on('input', '.jos-tag-in', function () {
        var mw = +$(this).closest('[data-key]').data('max-words') || 0, w = this.value.trim().split(/\s+/).filter(Boolean);
        if (mw && w.length > mw) { this.value = w.slice(0, mw).join(' '); toast('warning', 'Tagline can have up to ' + mw + ' words'); }
        cur.shop_tagline = this.value.trim(); draw();
    });
    // preview popup (button or click on the live preview)
    var pvZoom = 'page';
    function openPv(keep) {
        var $pv = $('#jos-pv'); if (!$pv.length || !window.JOS_RECEIPT) return;
        if (!keep) pvZoom = 'page';
        $pv.prop('hidden', false); $('body').addClass('jos-pv-open');
        $pv.find('.jos-pv-in').html(window.JOS_RECEIPT(cur));
        $pv.find('.jos-pv-zm button').each(function () { $(this).toggleClass('on', $(this).data('z') === pvZoom); });
        setTimeout(function () { fitDoc($pv.find('.jos-pv-in'), pvZoom); }, 0);
    }
    function closePv() { $('#jos-pv').prop('hidden', true); $('body').removeClass('jos-pv-open'); }
    $root.on('click', '.jos-preview-btn, .jos-live', function () {
        var ev = $.Event('ju:order-settings:preview'); $(document).trigger(ev, [JSON.parse(JSON.stringify(cur))]);
        if (!ev.isDefaultPrevented()) openPv();
    });
    $(document).on('click', '#jos-pv .jos-pv-x', closePv);
    $(document).on('click', '#jos-pv', function (e) { if (e.target === this) closePv(); });
    $(document).on('click', '#jos-pv .jos-pv-zm button', function () { pvZoom = $(this).data('z'); openPv(true); });
    $(document).on('keydown', function (e) { if (e.key === 'Escape' && !$('#jos-pv').prop('hidden')) closePv(); });
    /* ===================== end NEW ADDITION (v12) ===================== */
    draw();
});
</script>
