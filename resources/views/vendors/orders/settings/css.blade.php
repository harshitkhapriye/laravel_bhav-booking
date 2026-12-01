{{-- NEW ADDITION (v11): Order setting page styles (scoped under .jos-root) --}}
<style>
.jos-root { --or: #F07A1A; --ord: #C2560A; --soft: #FFF7F0; --line: #ECEEF2; --text: #1F2937; --mut: #6B7280; --green: #15803D; margin: 6px 0 24px; color: var(--text); }
.jos-root * { box-sizing: border-box; }
.jos-g { display: grid; grid-template-columns: 250px minmax(0, 1fr); gap: 18px; align-items: start; }
.jos-side { background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: 10px; position: sticky; top: 80px; }
.jos-side-h { font-size: 11px; font-weight: 800; letter-spacing: .8px; text-transform: uppercase; color: var(--mut); margin: 6px 8px 8px; }
.jos-cat { display: flex; align-items: center; gap: 10px; width: 100%; border: 1px solid transparent; background: transparent; border-radius: 12px; padding: 9px 10px; text-align: left; cursor: pointer; margin-bottom: 4px; }
.jos-cat:hover { background: var(--soft); }
.jos-cat.on { background: var(--soft); border-color: #F5C79E; }
.jos-ci { width: 30px; height: 30px; flex: 0 0 30px; border-radius: 9px; display: grid; place-items: center; background: #F3F4F6; color: var(--text); font-size: 13px; }
.jos-cat.on .jos-ci { background: var(--or); color: #fff; }
.jos-ct { flex: 1; min-width: 0; }
.jos-ct b { display: block; font-size: 13.5px; font-weight: 700; }
.jos-cat.on .jos-ct b { color: var(--ord); }
.jos-ct small { display: block; font-size: 10.5px; color: var(--mut); }
.jos-badge { font-style: normal; font-size: 10.5px; font-weight: 800; padding: 2px 8px; border-radius: 999px; background: #DCFCE7; color: var(--green); white-space: nowrap; }
.jos-col { min-width: 0; }
.jos-main { background: #fff; border: 1px solid var(--line); border-bottom: 0; border-radius: 16px 16px 0 0; padding: 18px 20px 8px; }
.jos-h { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
.jos-h h3 { margin: 0; font-size: 18px; font-weight: 800; }
.jos-h p { margin: 4px 0 0; font-size: 13px; color: var(--mut); }
.jos-btn { border: 1px solid var(--or); background: #fff; color: var(--ord); border-radius: 999px; padding: 8px 16px; font-size: 12.5px; font-weight: 800; cursor: pointer; }
.jos-btn:hover { background: var(--soft); }
.jos-cnt { font-size: 12.5px; font-weight: 800; color: var(--green); background: #F0FDF4; border-radius: 999px; padding: 6px 12px; }
.jos-sec { margin-bottom: 18px; }
.jos-sec h4 { margin: 0 0 8px; font-size: 12px; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; color: var(--mut); }
.jos-sec > .jos-one { border: 1px solid var(--line); border-top-width: 0; }
.jos-sec > h4 + .jos-one, .jos-sec > .jos-one:first-child { border-top-width: 1px; border-radius: 12px 12px 0 0; }
.jos-sec > .jos-one:last-child { border-radius: 0 0 12px 12px; }
.jos-sec > h4 + .jos-one:last-child, .jos-sec > .jos-one:only-child { border-radius: 12px; }
.jos-list { border: 1px solid var(--line); border-radius: 12px; overflow: hidden; background: #fff; }
.jos-row { display: flex; align-items: center; gap: 14px; padding: 12px 14px; border-bottom: 1px solid #F3F4F6; background: #fff; }
.jos-list .jos-row:last-child { border-bottom: 0; }
.jos-grid2 { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(280px, 100%), 1fr)); }
.jos-grid2 .jos-row { border-right: 1px solid #F3F4F6; }
.jos-tx { flex: 1; min-width: 0; }
.jos-tx b { display: block; font-size: 13.5px; font-weight: 700; }
.jos-tx small { display: block; font-size: 12px; color: var(--mut); margin-top: 1px; }
.jos-c { flex: 0 0 auto; display: flex; justify-content: flex-end; }
.jos-sel, .jos-in { border: 1px solid #D1D5DB; border-radius: 8px; padding: 8px 10px; font-size: 13px; background: #fff; color: var(--text); min-width: 230px; height: auto; }
.jos-num { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; color: var(--mut); }
.jos-num input { width: 72px; border: 1px solid #D1D5DB; border-radius: 8px; padding: 8px 10px; font-size: 13px; text-align: center; }
.jos-sw { display: inline-flex; align-items: center; gap: 8px; border: 0; background: transparent; cursor: pointer; padding: 4px 0; }
.jos-knob { width: 36px; height: 20px; border-radius: 999px; background: #E5E7EB; position: relative; transition: background .2s; flex: 0 0 36px; }
.jos-knob::after { content: ""; position: absolute; left: 3px; top: 3px; width: 14px; height: 14px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.25); transition: left .2s; }
.jos-sw.on .jos-knob { background: var(--or); }
.jos-sw.on .jos-knob::after { left: 19px; }
.jos-sw em { font-style: normal; font-size: 12px; font-weight: 700; color: var(--mut); min-width: 34px; text-align: left; }
.jos-sw.on em { color: var(--ord); }
.jos-quick { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; font-size: 12.5px; color: var(--mut); margin-bottom: 10px; }
.jos-quick button { border: 1px solid var(--line); background: #fff; border-radius: 999px; padding: 5px 12px; font-size: 12px; font-weight: 700; color: var(--text); cursor: pointer; }
.jos-quick button:hover { border-color: var(--or); color: var(--ord); }
.jos-prev { margin-top: 14px; border: 1px dashed #F5C79E; border-radius: 12px; padding: 12px; background: #FFFBF7; overflow-x: auto; }
.jos-prev > span { display: block; font-size: 11px; font-weight: 800; color: var(--ord); letter-spacing: .5px; text-transform: uppercase; margin-bottom: 8px; }
.jos-prev table { width: 100%; border-collapse: collapse; font-size: 12px; min-width: 420px; }
.jos-prev th { background: #FFF1E4; text-align: left; padding: 6px 8px; font-size: 11px; color: #7A3A0C; white-space: nowrap; }
.jos-prev td { padding: 6px 8px; border-bottom: 1px solid var(--line); white-space: nowrap; }
.jos-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(170px, 100%), 1fr)); gap: 12px; }
.jos-card { position: relative; border: 2px solid var(--line); border-radius: 14px; background: #fff; padding: 14px 12px 12px; display: flex; flex-direction: column; align-items: center; gap: 6px; cursor: pointer; text-align: center; }
.jos-card:hover { border-color: #F5C79E; }
.jos-card.on { border-color: var(--or); background: var(--soft); }
.jos-card b { font-size: 14px; } .jos-card small { font-size: 11.5px; color: var(--mut); line-height: 1.4; }
.jos-paper { font-size: 10.5px; font-weight: 800; border: 1px solid var(--line); border-radius: 4px; padding: 1px 7px; }
.jos-tick { display: none; position: absolute; z-index: 2; top: 8px; right: 8px; font-size: 10.5px; font-weight: 800; color: #fff; background: var(--or); border-radius: 999px; padding: 2px 8px; }
.jos-card.on .jos-tick { display: block; }
.jos-thumb { width: 84px; height: 108px; border: 1px solid #D1D5DB; border-radius: 8px; background: #fff; padding: 8px; display: flex; flex-direction: column; gap: 5px; }
.jos-thumb i { display: block; height: 4px; border-radius: 2px; background: #E5E7EB; }
.jos-thumb .h { height: 8px; width: 70%; margin: 0 auto 2px; background: #FDBA74; }
.jos-thumb .s { width: 55%; } .jos-thumb .r { width: 45%; margin-left: auto; } .jos-thumb .g { margin-top: auto; }
.jos-thumb .t { height: 10px; background: repeating-linear-gradient(90deg, #FED7AA 0 30%, transparent 30% 35%); }
.jos-thumb-thermal { width: 56px; } .jos-thumb-karigar .r { display: none; } .jos-thumb-compact { height: 88px; }
.jos-empty { border: 1px dashed #D9DDE3; border-radius: 14px; padding: 40px 16px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 6px; background: #FCFCFD; }
.jos-empty i { font-size: 26px; color: var(--or); } .jos-empty b { font-size: 15px; } .jos-empty small { font-size: 12px; color: var(--mut); }
.jos-bar { position: sticky; bottom: 0; display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid var(--line); border-radius: 0 0 16px 16px; padding: 12px 20px; box-shadow: 0 -6px 16px rgba(0,0,0,.04); z-index: 5; }
.jos-bar > span { flex: 1; font-size: 12.5px; font-weight: 700; color: var(--green); }
.jos-bar.dirty > span { color: var(--ord); }
.jos-bar.dirty > span::before { content: "● "; }
.jos-save { border: 0; border-radius: 999px; padding: 10px 22px; font-size: 13px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #F59E42, #F07A1A); cursor: pointer; }
.jos-bar:not(.dirty) .jos-save { opacity: .55; }
.jos-disc { border: 1px solid var(--line); background: #fff; border-radius: 999px; padding: 9px 16px; font-size: 12.5px; font-weight: 700; cursor: pointer; color: var(--text); }
.jos-bar:not(.dirty) .jos-disc { visibility: hidden; }
@media (max-width: 860px) {
    .jos-g { grid-template-columns: minmax(0, 1fr); }
    .jos-side { position: static; display: flex; gap: 6px; overflow-x: auto; padding: 6px; }
    .jos-side-h, .jos-ct small { display: none; }
    .jos-cat { flex: 0 0 auto; width: auto; margin: 0; white-space: nowrap; }
}
@media (max-width: 620px) {
    .jos-main { padding: 14px 12px 6px; }
    .jos-row { flex-wrap: wrap; gap: 8px; }
    .jos-row:has(.jos-sw), .jos-row:has(.jos-num) { flex-wrap: nowrap; }
    .jos-c:has(.jos-sel), .jos-c:has(.jos-in) { flex: 1 1 100%; }
    .jos-sel, .jos-in { min-width: 0; width: 100%; }
    .jos-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .jos-card small { display: none; }
    .jos-bar { padding: 10px 12px; }
    .jos-bar:not(.dirty) { display: none; }
}

/* ===================== NEW ADDITION (v12) ===================== */
/* live preview beside the settings */
.jos-fw { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 300px); gap: 14px 16px; align-items: start; margin-bottom: 18px; }
.jos-fw-l { min-width: 0; }
.jos-live { display: flex; flex-direction: column; gap: 8px; border: 1.5px solid #E2D6CB; border-radius: 14px; background: #ECE7E2; padding: 10px; cursor: zoom-in; text-align: left; position: sticky; top: 80px; width: 100%; }
.jos-live:hover { border-color: var(--or); box-shadow: 0 4px 14px rgba(240,122,26,.15); }
.jos-live-t { font-size: 11px; font-weight: 800; letter-spacing: .5px; text-transform: uppercase; color: #7A3A0C; }
.jos-live-w { display: block; overflow: hidden; position: relative; pointer-events: none; border-radius: 4px; }
.jos-live-in { display: block; }
.jos-live-o { align-self: center; font-size: 11.5px; font-weight: 800; color: var(--ord); background: #fff; border-radius: 999px; padding: 4px 12px; border: 1px solid #F5C79E; }
.jos-fw .jos-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.jos-card { border-color: #E2D6CB; } .jos-card small { color: #4B5563; }
/* dropdown sections */
.jos-acc { border: 1.5px solid #F2C9A3; border-radius: 14px; background: #fff; margin-bottom: 12px; overflow: hidden; }
.jos-acc-h { display: flex; align-items: center; gap: 12px; width: 100%; border: 0; background: #FFF6EE; padding: 13px 14px; cursor: pointer; text-align: left; }
.jos-acc-h:hover { background: #FFEEDD; }
.jos-acc.open .jos-acc-h { background: #FFEBD7; border-bottom: 1.5px solid #F2C9A3; }
.jos-acc-i { width: 36px; height: 36px; flex: 0 0 36px; border-radius: 10px; background: var(--or); color: #fff; display: grid; place-items: center; font-size: 15px; box-shadow: 0 2px 6px rgba(240,122,26,.3); }
.jos-acc-t { flex: 1; min-width: 0; } .jos-acc-t b { display: block; font-size: 15px; font-weight: 800; color: #7A3A0C; } .jos-acc-t small { font-size: 12px; color: #6B4A2E; font-weight: 600; }
.jos-acc-c { color: var(--ord); transition: transform .2s; } .jos-acc.open .jos-acc-c { transform: rotate(180deg); }
.jos-acc-b { display: none; padding: 12px 14px 14px; } .jos-acc.open .jos-acc-b { display: block; }
.jos-acc-b > .jos-one { border: 0; border-bottom: 1px solid #EDE3D9; border-radius: 0 !important; padding-left: 0; padding-right: 0; }
.jos-acc-b > .jos-one:last-child { border-bottom: 0; }
.jos-acc-b .jos-tx b { color: #111827; font-weight: 800; } .jos-acc-b .jos-tx small { color: #4B5563; }
.jos-acc-b .jos-quick button { border: 1.5px solid #E5C9AE; color: #7A3A0C; background: #FFF8F2; }
.jos-acc-b .jos-sw:not(.on) .jos-knob { background: #9CA3AF; }
.jos-acc-b .jos-prev { display: none; } /* the live preview shows the columns now */
/* Logo and branding */
.jos-bx-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.jos-bx { border: 1.5px solid #E2D6CB; border-radius: 14px; background: #fff; padding: 14px; min-width: 0; display: flex; flex-direction: column; gap: 10px; }
.jos-bx-wide { grid-column: 1 / -1; }
.jos-bx-wm .jos-bx { border: 0; padding: 0; }
.jos-bx-h { display: flex; align-items: flex-start; gap: 10px; } .jos-bx-h > div { flex: 1; min-width: 0; }
.jos-bx-ic { width: 34px; height: 34px; flex: 0 0 34px; border-radius: 10px; background: #FFEBD7; color: var(--ord); display: grid; place-items: center; font-size: 14px; }
.jos-bx-h b { display: block; font-size: 14px; color: #7A3A0C; font-weight: 800; } .jos-bx-h small { display: block; font-size: 12px; color: #4B5563; margin-top: 1px; }
.jos-file { display: flex; align-items: center; gap: 8px; border: 1.5px dashed #D6C4B3; border-radius: 10px; padding: 8px 8px 8px 12px; cursor: pointer; background: #FFFCF9; margin: 0; position: relative; }
.jos-file:hover { border-color: var(--or); } .jos-file.has { border-style: solid; background: #F0FDF4; border-color: #86EFAC; }
.jos-file input { position: absolute; width: 1px; height: 1px; opacity: 0; }
.jos-fn { flex: 1; min-width: 0; font-size: 13px; color: #4B5563; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; } .jos-file.has .jos-fn { color: var(--green); }
.jos-br { background: var(--or); color: #fff; border-radius: 7px; padding: 6px 12px; font-size: 12px; font-weight: 800; }
.jos-img-prev { display: flex; align-items: center; gap: 10px; border: 1px solid #EDE3D9; border-radius: 10px; padding: 8px; background: repeating-conic-gradient(#F7F3EF 0 25%, #fff 0 50%) 0 0 / 14px 14px; }
.jos-img-prev[hidden] { display: none; }
.jos-img-prev img { height: 52px; max-width: 160px; object-fit: contain; }
.jos-img-rm { margin-left: auto; border: 1px solid #FCA5A5; background: #fff; color: #B91C1C; border-radius: 999px; padding: 4px 12px; font-size: 11.5px; font-weight: 800; cursor: pointer; }
.jos-demo { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; font-size: 11.5px; color: #4B5563; font-weight: 700; }
.jos-demo button { display: inline-flex; align-items: center; gap: 5px; border: 1.5px solid #E5C9AE; background: #FFF8F2; border-radius: 999px; padding: 3px 10px 3px 4px; cursor: pointer; }
.jos-demo button.on { border-color: var(--or); background: #FFEBD7; }
.jos-demo img { width: 22px; height: 22px; object-fit: contain; border-radius: 50%; background: #fff; } .jos-demo em { font-style: normal; font-size: 11.5px; font-weight: 700; color: #7A3A0C; }
.jos-bx-wm { display: grid; grid-template-columns: minmax(0, 1fr) 190px; gap: 14px; align-items: start; } .jos-bx-wm-l { display: flex; flex-direction: column; gap: 10px; min-width: 0; }
.jos-op { border: 1.5px solid #E2D6CB; border-radius: 12px; padding: 10px 12px; }
.jos-op-h { display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; font-weight: 800; color: #111827; } .jos-op-h b { background: var(--or); color: #fff; border-radius: 6px; padding: 2px 8px; font-size: 12px; }
.jos-op input { width: 100%; accent-color: var(--or); margin: 8px 0 2px; }
.jos-op-f { display: flex; justify-content: space-between; font-size: 10.5px; color: #6B7280; gap: 6px; } .jos-op-f em { font-style: normal; color: var(--ord); font-weight: 800; }
.jos-wm-t { display: block; text-align: center; font-size: 10.5px; font-weight: 800; letter-spacing: .5px; text-transform: uppercase; color: #7A3A0C; margin-bottom: 6px; }
.jos-wm-box { border: 1.5px solid #E2D6CB; border-radius: 10px; background: #fff; min-height: 150px; display: grid; place-items: center; padding: 8px; }
.jos-wm-none { font-size: 12px; color: #6B7280; text-align: center; }
.jos-wm-page { position: relative; width: 120px; height: 150px; border: 1px solid #E5E7EB; border-radius: 4px; padding: 10px; display: flex; flex-direction: column; gap: 9px; overflow: hidden; background: #fff; }
.jos-wm-page i { display: block; height: 5px; border-radius: 3px; background: #E5E7EB; } .jos-wm-page i.s { width: 60%; }
.jos-wm-page img { position: absolute; left: 50%; top: 50%; width: 80px; transform: translate(-50%, -50%); }
.jos-wc { font-size: 11.5px; font-weight: 800; color: #4B5563; border: 1.5px solid #D6C4B3; border-radius: 7px; padding: 2px 8px; white-space: nowrap; } .jos-wc.full { color: #B45309; border-color: #F59E0B; background: #FFFBEB; }
.jos-tag-in { width: 100%; min-width: 0; }
/* preview popup */
.jos-pv { position: fixed; inset: 0; z-index: 1060; background: rgba(17,24,39,.55); display: flex; align-items: center; justify-content: center; padding: 12px; }
.jos-pv[hidden] { display: none; }
body.jos-pv-open { overflow: hidden; }
.jos-pv-box { background: #F3F4F6; border-radius: 16px; width: min(880px, 100%); max-height: 94vh; display: flex; flex-direction: column; overflow: hidden; }
.jos-pv-bar { display: flex; align-items: center; gap: 10px; background: #fff; padding: 10px 14px; border-bottom: 1px solid var(--line); }
.jos-pv-bar b { font-size: 15px; }
.jos-pv-zm { margin-left: auto; display: inline-flex; background: #fff; border: 1px solid var(--line); border-radius: 999px; padding: 3px; }
.jos-pv-zm button { border: 0; background: transparent; border-radius: 999px; padding: 5px 11px; font-size: 11.5px; font-weight: 700; color: var(--mut); cursor: pointer; } .jos-pv-zm button.on { background: #374151; color: #fff; }
.jos-pv-x { border: 0; background: #FFEBD7; color: var(--ord); width: 32px; height: 32px; border-radius: 10px; font-weight: 800; cursor: pointer; }
.jos-pv-wrap { padding: 12px; overflow: auto; } .jos-pv-in { display: block; overflow: hidden; }
.jos-pv-in .jrc { box-shadow: 0 4px 18px rgba(0,0,0,.12); }
.jos-pv-note { margin: 0; padding: 8px 14px 12px; font-size: 11.5px; color: var(--mut); text-align: center; }
@media (max-width: 1100px) { .jos-bx-grid { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 900px) { .jos-fw { grid-template-columns: minmax(0, 1fr); } .jos-live { position: static; max-width: 340px; justify-self: center; } }
@media (max-width: 560px) { .jos-bx-wm { grid-template-columns: minmax(0, 1fr); } .jos-wm-box { min-height: 0; } .jos-pv-bar b { display: none; } }
/* NEW ADDITION (v12.1): note when the backend files are still v11 */
.jos-old-be { background: #FFFBEB; border: 1px solid #FCD34D; color: #92400E; border-radius: 12px; padding: 10px 14px; font-size: 12.5px; margin-bottom: 10px; }
.jos-old-be code { background: #FEF3C7; padding: 1px 5px; border-radius: 4px; color: #92400E; }
</style>
