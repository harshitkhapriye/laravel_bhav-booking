{{-- =====================================================================
     NEW ADDITION (v12): new order receipt page (screen + browser print).
     Opened from print.blade.php (same route vendor.orders.print, same variables).
     The OLD receipt is still there: ?old=1 on the same URL, and the PDF (?pdf=1) still uses the old design.
     ===================================================================== --}}
@php
    try { $S = class_exists(\App\Models\OrderSetting::class) ? \App\Models\OrderSetting::forShop() : []; } catch (\Throwable $e) { $S = []; }
    $jrcThermal = ($S['receipt_format'] ?? 'classic') === 'thermal';
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Order Receipt #{{ $order->order_unique }}</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
@include('vendors.orders.receive.receipt.css')
<style>
  html,body{margin:0;background:#EEF0F3;font-family:"Inter","Segoe UI",Arial,sans-serif}
  .jrcp-bar{position:sticky;top:0;z-index:10;display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:center;background:#fff;border-bottom:1px solid #E5E7EB;padding:10px 12px}
  .jrcp-bar a,.jrcp-bar button{border:1px solid #E5E7EB;background:#fff;color:#1F2937;border-radius:999px;padding:8px 16px;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;font-family:inherit}
  .jrcp-bar .pri{background:linear-gradient(135deg,#F59E42,#F07A1A);border-color:#F07A1A;color:#fff}
  .jrcp-bar .zm.on{background:#374151;color:#fff;border-color:#374151}
  .jrcp-wrap{padding:16px 10px 40px;overflow:hidden}
  .jrcp-wrap .jrc{box-shadow:0 4px 18px rgba(0,0,0,.12);transform-origin:top left}
  @page{size:{{ $jrcThermal ? '80mm auto' : 'A4' }};margin:{{ $jrcThermal ? '0' : '8mm' }}}
  @media print{html,body{background:#fff}.jrcp-bar{display:none!important}.jrcp-wrap{padding:0;height:auto!important}.jrcp-wrap .jrc{margin:0!important;min-height:0}}
</style>
</head>
<body>
  <div class="jrcp-bar">
    <button type="button" class="pri" onclick="window.print()">🖨 Print</button>
    <button type="button" class="zm on" data-z="page">Full page</button>
    <button type="button" class="zm" data-z="width">Zoom in</button>
    {{-- old receipt PDF (old design) is still available --}}
    <a href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}" target="_blank">PDF (old design)</a>
    <a href="{{ route('vendor.orders.list') }}">← Order list</a>
  </div>
  <div class="jrcp-wrap" id="jrcp-wrap">
    @include('vendors.orders.receive.receipt.doc', ['S' => $S])
  </div>
@if (!array_key_exists('logo_image', (array) config('order_settings.fields', [])))
{{-- NEW ADDITION (v12.1): backend config is still v11 -> use the Logo and branding saved in this browser by the setting page --}}
<script>
(function () {
  var L = {}; try { L = JSON.parse(localStorage.getItem('ju_order_set_local') || '{}') || {}; } catch (e) {}
  var d = document.querySelector('.jrc'); if (!d) return;
  var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var okImg = function (v) { return typeof v === 'string' && /^(data:image\/(png|jpe?g|webp|svg\+xml)[;,]|\/|https?:\/\/)/.test(v); };
  var th = d.classList.contains('jrc-th');
  if (okImg(L.logo_image)) {
    var lg = d.querySelector('.jrc-logo'); if (lg) lg.outerHTML = '<img class="jrc-logo-img" src="' + esc(L.logo_image) + '" alt="Shop logo">';
    var ts = d.querySelector('.t-shop'); if (ts && !ts.querySelector('.t-logo')) ts.insertAdjacentHTML('afterbegin', '<img class="t-logo" src="' + esc(L.logo_image) + '" alt="">');
  }
  if ('shop_tagline' in L) {
    var t = String(L.shop_tagline || '').trim(), tag = d.querySelector('.jrc-tag');
    if (tag) { if (t) tag.textContent = t; else tag.remove(); }
    else if (t) { var b = d.querySelector(th ? '.t-shop b' : '.jrc-shop b'); if (b) b.insertAdjacentHTML('afterend', th ? '<small>' + esc(t) + '</small>' : '<small class="jrc-tag">' + esc(t) + '</small>'); }
  }
  if (!th && okImg(L.watermark_image) && !d.querySelector('.jrc-wm')) d.insertAdjacentHTML('afterbegin', '<img class="jrc-wm" src="' + esc(L.watermark_image) + '" alt="" style="opacity:' + (Math.max(1, Math.min(100, +L.watermark_opacity || 6)) / 100) + '">');
  if (!th && okImg(L.signature_image)) { var sg = d.querySelector('.jrc-sign > div:last-child'); if (sg && !sg.querySelector('.jrc-sig-img')) sg.insertAdjacentHTML('afterbegin', '<img class="jrc-sig-img" src="' + esc(L.signature_image) + '" alt="Signature">'); }
})();
</script>
@endif
<script>
(function () {
  var z = 'page', w = document.getElementById('jrcp-wrap'), d = w.querySelector('.jrc');
  function fit() {
    d.style.transform = 'none'; d.style.marginLeft = '0';
    var sc = Math.min(1, (w.clientWidth - 20) / d.offsetWidth);
    if (z === 'page') sc = Math.min(sc, (innerHeight - 90) / d.offsetHeight);
    d.style.transform = 'scale(' + sc + ')'; d.style.marginLeft = Math.max(0, (w.clientWidth - 20 - d.offsetWidth * sc) / 2) + 'px';
    w.style.height = Math.ceil(d.offsetHeight * sc + 56) + 'px';
  }
  document.querySelectorAll('.jrcp-bar .zm').forEach(function (b) { b.onclick = function () { z = b.dataset.z; document.querySelectorAll('.jrcp-bar .zm').forEach(function (x) { x.classList.toggle('on', x === b); }); fit(); }; });
  addEventListener('resize', fit); addEventListener('beforeprint', function () { d.style.transform = 'none'; d.style.marginLeft = '0'; w.style.height = 'auto'; }); addEventListener('afterprint', fit);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit); fit();
})();
</script>
</body>
</html>
