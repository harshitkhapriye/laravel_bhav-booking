{{-- =====================================================================
     NEW ADDITION (v12): styles of the new order receipt (A4 + Thermal 80mm).
     Used by: receive/receipt/page.blade.php (real receipt) and settings (live preview).
     Everything is scoped under .jrc so nothing else on the page changes.
     ===================================================================== --}}
<style>
.jrc{--o:#F07A1A;--od:#7A3A0C;--ol:#FFF1E4;--ln:#E5E7EB;--mu:#6B7280;width:794px;min-height:1123px;background:#fff;color:#111827;padding:40px 44px 28px;font-family:"Inter","Segoe UI",Arial,sans-serif;font-size:12px;line-height:1.45;display:flex;flex-direction:column;position:relative;box-sizing:border-box;margin:0 auto}
.jrc *{box-sizing:border-box}
.jrc>*{position:relative}
.jrc>.jrc-wm{position:absolute;left:50%;top:50%;width:52%;max-width:420px;transform:translate(-50%,-50%);pointer-events:none;z-index:0}
.jrc .jrc-lbl{display:block;font-size:9.5px;font-weight:800;letter-spacing:.6px;text-transform:uppercase;color:#9A3412;margin-bottom:3px}
.jrc-top{display:flex;justify-content:space-between;gap:16px;border-bottom:3px solid var(--o);padding-bottom:12px;margin-bottom:14px}
.jrc-shop{display:flex;gap:12px;align-items:flex-start}
.jrc-logo{width:46px;height:46px;flex:0 0 46px;border-radius:12px;background:linear-gradient(135deg,#F59E42,#D9620A);color:#fff;font-weight:900;font-size:18px;display:flex;align-items:center;justify-content:center}
.jrc-logo-img{width:54px;height:54px;flex:0 0 54px;object-fit:contain;border-radius:10px}
.jrc-shop b{display:block;font-size:18px;color:var(--od);letter-spacing:.3px;text-transform:uppercase}
.jrc-shop small{display:block;color:#4B5563;font-size:10.5px}
.jrc-shop .jrc-tag{color:#9A3412;font-weight:700;letter-spacing:.4px;text-transform:uppercase;font-size:9.5px}
.jrc-title{text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:3px}
.jrc-title b{font-size:20px;letter-spacing:1.5px}.jrc-title small{font-size:10px;color:var(--mu);font-weight:700}
.jrc-title.solo{align-items:center;text-align:center;border-bottom:3px solid var(--o);padding-bottom:10px;margin-bottom:14px}
.jrc-urg{font-size:10px;font-weight:900;color:#B91C1C;border:1.5px solid #B91C1C;border-radius:4px;padding:1px 6px}
.jrc-info{display:flex;gap:14px;margin-bottom:14px}
.jrc-to,.jrc-meta{flex:1;border:1px solid var(--ln);border-radius:8px;padding:10px 12px}
.jrc-to b{display:block;font-size:14px}.jrc-to small{display:block;color:#4B5563}
.jrc-meta{display:grid;grid-template-columns:1fr 1fr;gap:6px 12px}.jrc-meta span{display:block;font-size:9.5px;color:var(--mu);font-weight:700}.jrc-meta b{font-size:12px}
.jrc-tbl{width:100%;border-collapse:collapse;margin-bottom:12px}
.jrc-tbl th{background:var(--ol);color:var(--od);font-size:10px;text-transform:uppercase;letter-spacing:.3px;padding:7px 6px;border-top:1.5px solid var(--o);border-bottom:1.5px solid var(--o);text-align:left;white-space:nowrap}
.jrc-tbl td{padding:7px 6px;border-bottom:1px solid #EEF0F3;vertical-align:top}
.jrc-tbl td small{display:block;color:var(--mu);font-size:10px}
.jrc-tbl .r{text-align:right;white-space:nowrap}.jrc-tbl .c{text-align:center;width:26px}
.jrc-tbl tfoot td{border-top:1.5px solid #D1D5DB;border-bottom:0;font-weight:700;background:#FAFAFA}
.jrc-low{display:flex;gap:16px;align-items:flex-start;margin-bottom:12px}
.jrc-left{flex:1;display:flex;flex-direction:column;gap:10px;min-width:0}
.jrc-words{border:1px dashed #F5C79E;background:#FFFBF7;border-radius:8px;padding:8px 10px;font-weight:700}
.jrc-box{border:1px solid var(--ln);border-radius:8px;padding:8px 10px}.jrc-box .jrc-r{display:flex;justify-content:space-between;padding:2px 0;gap:10px}
.jrc-tot{width:270px;flex:0 0 270px;border:1px solid var(--ln);border-radius:8px;overflow:hidden}
.jrc-tot div{display:flex;justify-content:space-between;padding:6px 12px;border-bottom:1px solid #F3F4F6;gap:10px}
.jrc-tot .g{background:var(--ol);font-size:14px}.jrc-tot .g b{color:var(--od)}.jrc-tot .p b{color:#15803D}
.jrc-tot .d{background:#FEF2F2;font-size:13px;border-bottom:0}.jrc-tot .d b{color:#B91C1C}
.jrc-tot .d.ok{background:#F0FDF4}.jrc-tot .d.ok b,.jrc-tot .d.ok span{color:#15803D}
.jrc-terms{font-size:10.5px;color:#4B5563;margin-bottom:10px}.jrc-terms ol{margin:0;padding-left:16px}
.jrc-sign{display:flex;justify-content:space-between;gap:30px;margin-top:auto;padding-top:40px}
.jrc-sign>div{flex:0 0 200px;text-align:center;font-size:10.5px;font-weight:700;color:#374151}.jrc-sign i{display:block;border-top:1.5px solid #9CA3AF;margin-bottom:5px}
.jrc-sig-img{display:block;height:44px;max-width:170px;object-fit:contain;margin:-48px auto 4px}
.jrc-foot{text-align:center;font-size:9.5px;color:#9CA3AF;border-top:1px solid #EEF0F3;padding-top:8px;margin-top:14px}
/* ---------- Thermal 80mm ---------- */
.jrc.jrc-th{width:302px;min-height:0;padding:14px 12px 12px;font-family:"Courier New",ui-monospace,monospace;font-size:11px;line-height:1.35;color:#111;display:block}
.jrc-th .t-shop{text-align:center;border-bottom:1px dashed #555;padding-bottom:6px;margin-bottom:6px}.jrc-th .t-shop b{display:block;font-size:13.5px;letter-spacing:.3px;text-transform:uppercase}.jrc-th .t-shop small{display:block;font-size:9.5px}
.jrc-th .t-logo{display:block;width:40px;height:40px;object-fit:contain;margin:0 auto 4px;filter:grayscale(1) contrast(1.2)}
.jrc-th .t-ttl{text-align:center;font-weight:800;font-size:12px;letter-spacing:1px;margin-bottom:6px}.jrc-th .t-ttl i{font-style:normal;font-size:10px;border:1px solid #111;padding:0 3px}
.jrc-th .t-meta{display:grid;grid-template-columns:1fr 1fr;gap:1px 8px;border-top:1px dashed #555;border-bottom:1px dashed #555;padding:5px 0;margin-bottom:5px}
.jrc-th .t-meta div{display:flex;gap:4px;min-width:0}.jrc-th .t-meta .w{grid-column:1/-1}.jrc-th .t-meta span{color:#555}.jrc-th .t-meta span:after{content:":"}.jrc-th .t-meta b{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.jrc-th .t-ih{display:flex;justify-content:space-between;font-weight:800;border-bottom:1px solid #111;padding-bottom:2px;margin-bottom:3px}
.jrc-th .t-it{padding:3px 0;border-bottom:1px dotted #bbb}.jrc-th .t-it small{display:block;font-size:9.5px;color:#444;padding-left:12px}
.jrc-th .t-r{display:flex;justify-content:space-between;gap:8px}.jrc-th .t-r span{min-width:0}.jrc-th .t-r b{white-space:nowrap}
.jrc-th .t-r.big{font-size:12.5px;font-weight:800;padding:2px 0}.jrc-th .t-r.sm{font-size:10px;color:#444;padding-left:8px}
.jrc-th .t-sep{border-top:1px dashed #555;margin:5px 0}
.jrc-th .t-note{font-size:9.5px;margin-top:5px;color:#333}.jrc-th .t-note.c{text-align:center;border-top:1px dashed #555;padding-top:5px}
.jrc-th .t-sign{margin-top:14px;font-size:10px}.jrc-th .t-foot{text-align:center;margin-top:8px;font-size:10px;font-weight:700}
@media print{.jrc{box-shadow:none!important;transform:none!important;margin:0!important}}
</style>
