(function ($) {
    'use strict';

    var page = document.getElementById('ssPage');
    if (!page) {
        return;
    }

    document.body.classList.add('ss-page-host');

    var viewOrder = ['metal', 'money', 'totals', 'all'];
    var viewButtons = Array.prototype.slice.call(page.querySelectorAll('.ss-view-btn'));
    var viewPill = document.getElementById('ssViewPill');
    var segButtons = Array.prototype.slice.call(page.querySelectorAll('.ss-seg-btn'));

    var modalEl = $('#ssEditModal');
    var editForm = document.getElementById('ssEditForm');
    var modalTitle = document.getElementById('ssEditModalTitle');
    var modalCurrent = document.getElementById('ssEditCurrentValue');
    var valueLabel = document.getElementById('ssEditValueLabel');
    var valueInput = document.getElementById('ssEditValueInput');
    var remarkInput = document.getElementById('ssEditRemarkInput');
    var valueError = document.getElementById('ssEditValueError');
    var remarkError = document.getElementById('ssEditRemarkError');
    var saveBtn = document.getElementById('ssEditSaveBtn');
    var toastWrap = document.getElementById('ssToastWrap');

    var activeTrigger = null;
    var activeRequest = null;
    var isSaving = false;

    function formatIndianNumber(absNum, decimals) {
        var fixed = Math.abs(absNum).toFixed(decimals);
        var parts = fixed.split('.');
        var intPart = parts[0];
        var decPart = parts[1] || '';

        if (intPart.length > 3) {
            var lastThree = intPart.slice(-3);
            var rest = intPart.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
            intPart = rest + ',' + lastThree;
        }

        return decimals > 0 ? intPart + '.' + decPart : intPart;
    }

    function fmtInr(value, forceSign) {
        var num = Number(value || 0);
        if (!isFinite(num)) {
            num = 0;
        }
        num = Math.round(num * 100) / 100;
        var isNeg = num < 0;
        var abs = Math.abs(num);
        var hasDecimals = Math.abs(abs - Math.round(abs)) >= 0.005;
        var formatted = formatIndianNumber(abs, hasDecimals ? 2 : 0);

        if (isNeg) {
            return '\u2212 \u20B9' + formatted;
        }
        if (forceSign && num > 0.004) {
            return '+\u20B9' + formatted;
        }
        return '\u20B9' + formatted;
    }

    function fmtWt(value, signed) {
        var num = Number(value || 0);
        if (!isFinite(num)) {
            num = 0;
        }
        num = Math.round(num * 1000) / 1000;
        if (Math.abs(num) < 0.0005) {
            num = 0;
        }
        var abs = Math.abs(num).toFixed(3);
        if (num < 0) {
            return '\u2212' + abs;
        }
        if (signed && num > 0) {
            return '+' + abs;
        }
        return abs;
    }

    function setToast(message, isError) {
        if (window.toastr && typeof window.toastr.success === 'function') {
            if (isError) {
                window.toastr.error(message);
            } else {
                window.toastr.success(message);
            }
            return;
        }

        if (!toastWrap) {
            return;
        }

        var el = document.createElement('div');
        el.className = 'ss-toast' + (isError ? ' is-error' : '');
        el.textContent = message;
        toastWrap.appendChild(el);
        window.setTimeout(function () {
            if (el.parentNode) {
                el.parentNode.removeChild(el);
            }
        }, 3200);
    }

    function setCell(key, text, isZero, signMode) {
        var nodes = page.querySelectorAll('[data-ss="' + key + '"]');
        Array.prototype.forEach.call(nodes, function (node) {
            node.textContent = text;
            node.classList.toggle('is-zero', Boolean(isZero));
            if (signMode === 'signed') {
                node.classList.remove('ss-pos', 'ss-neg');
                if (!isZero) {
                    var isNeg = text.indexOf('\u2212') !== -1 || text.indexOf('-') === 0;
                    node.classList.add(isNeg ? 'ss-neg' : 'ss-pos');
                }
            } else if (signMode === 'neg_only') {
                node.classList.remove('ss-neg');
                if (!isZero && (text.indexOf('\u2212') !== -1 || text.indexOf('-') === 0)) {
                    node.classList.add('ss-neg');
                }
            }
        });
    }

    function updateEditButtonValue(selector, rawValue, decimals) {
        var btn = page.querySelector(selector);
        if (btn) {
            btn.setAttribute('data-edit-value', Number(rawValue || 0).toFixed(decimals));
        }
    }

    function applySummary(summary) {
        if (!summary) {
            return;
        }

        // Bullion
        if (summary.bullion) {
            var bg = Number(summary.bullion.gold_fine || 0);
            var bs = Number(summary.bullion.silver_fine || 0);
            setCell('bullion.gold_fine', fmtWt(bg), Math.abs(bg) < 0.0005);
            setCell('bullion.silver_fine', fmtWt(bs), Math.abs(bs) < 0.0005);
            updateEditButtonValue('[data-edit-type="bullion_gold"]', bg, 3);
            updateEditButtonValue('[data-edit-type="bullion_silver"]', bs, 3);
        }

        // Shop metal
        if (summary.shop_metal && summary.shop_metal.gold && summary.shop_metal.silver) {
            var sg = summary.shop_metal.gold;
            var ss = summary.shop_metal.silver;
            setCell('shop_metal.gold.fine', fmtWt(sg.fine), Math.abs(Number(sg.fine)) < 0.0005);
            setCell('shop_metal.gold.net', fmtWt(sg.net), Math.abs(Number(sg.net)) < 0.0005);
            setCell('shop_metal.gold.gross', fmtWt(sg.gross), Math.abs(Number(sg.gross)) < 0.0005);
            setCell('shop_metal.silver.fine', fmtWt(ss.fine), Math.abs(Number(ss.fine)) < 0.0005);
            setCell('shop_metal.silver.net', fmtWt(ss.net), Math.abs(Number(ss.net)) < 0.0005);
            setCell('shop_metal.silver.gross', fmtWt(ss.gross), Math.abs(Number(ss.gross)) < 0.0005);
        }

        // Amount (cash, banks, total)
        if (summary.amount) {
            var cash = Number(summary.amount.shop_cash || 0);
            var totalAmt = Number(summary.amount.total || 0);
            setCell('amount.shop_cash', fmtInr(cash), Math.abs(cash) < 0.005);
            setCell('amount.total', fmtInr(totalAmt), Math.abs(totalAmt) < 0.005);
            updateEditButtonValue('[data-edit-type="cash"]', cash, 2);

            if (Array.isArray(summary.amount.banks)) {
                summary.amount.banks.forEach(function (bank) {
                    var bal = Number(bank.balance || 0);
                    setCell('bank.' + bank.id + '.balance', fmtInr(bal), Math.abs(bal) < 0.005);
                    updateEditButtonValue('[data-edit-type="bank"][data-bank-id="' + bank.id + '"]', bal, 2);
                });
            }
        }

        // Grand total
        if (summary.grand_total) {
            var gt = summary.grand_total;
            if (gt.metals && gt.metals.gold && gt.metals.silver) {
                var gg = gt.metals.gold;
                var gs = gt.metals.silver;
                setCell('grand_total.metals.gold.fine', fmtWt(gg.fine), Math.abs(Number(gg.fine)) < 0.0005);
                setCell('grand_total.metals.gold.net', fmtWt(gg.net), Math.abs(Number(gg.net)) < 0.0005);
                setCell('grand_total.metals.gold.gross', fmtWt(gg.gross), Math.abs(Number(gg.gross)) < 0.0005);
                setCell('grand_total.metals.silver.fine', fmtWt(gs.fine), Math.abs(Number(gs.fine)) < 0.0005);
                setCell('grand_total.metals.silver.net', fmtWt(gs.net), Math.abs(Number(gs.net)) < 0.0005);
                setCell('grand_total.metals.silver.gross', fmtWt(gs.gross), Math.abs(Number(gs.gross)) < 0.0005);
            }
            var gtCash = Number(gt.cash || 0);
            var gtBank = Number(gt.bank || 0);
            var gtUdhar = Number(gt.udhar || 0);
            var gtGirvi = Number(gt.girvi || 0);
            var gtLiq = Number(gt.liquidity || 0);
            setCell('grand_total.cash', fmtInr(gtCash), Math.abs(gtCash) < 0.005);
            setCell('grand_total.bank', fmtInr(gtBank), Math.abs(gtBank) < 0.005);
            setCell('grand_total.udhar', fmtInr(gtUdhar), Math.abs(gtUdhar) < 0.005, 'neg_only');
            setCell('grand_total.girvi', fmtInr(gtGirvi), Math.abs(gtGirvi) < 0.005);
            setCell('grand_total.liquidity', fmtInr(gtLiq), Math.abs(gtLiq) < 0.005);
        }
    }

    function updatePill(viewName) {
        if (!viewPill) {
            return;
        }
        var idx = viewOrder.indexOf(viewName);
        if (idx < 0) {
            idx = 3;
        }
        viewPill.style.transform = 'translateX(' + (idx * 100) + '%)';
    }

    function switchView(viewName) {
        if (viewOrder.indexOf(viewName) === -1) {
            viewName = 'all';
        }
        page.setAttribute('data-view', viewName);

        viewButtons.forEach(function (btn) {
            var active = btn.getAttribute('data-target-view') === viewName;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        updatePill(viewName);

        var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!prefersReduced) {
            var visibleCards = Array.prototype.slice.call(page.querySelectorAll('.ss-card')).filter(function (c) {
                return c.offsetParent !== null;
            });
            page.classList.add('is-switching');
            visibleCards.forEach(function (card, i) {
                card.classList.remove('ss-enter');
                void card.offsetWidth;
                card.style.animationDelay = Math.min(i * 40, 280) + 'ms';
                card.classList.add('ss-enter');
            });
        }
    }

    viewButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            switchView(btn.getAttribute('data-target-view'));
        });
    });

    segButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.getAttribute('data-mode');
            if (mode !== 'list') {
                setToast(mode.charAt(0).toUpperCase() + mode.slice(1) + ' view is coming soon.', false);
            }
        });
    });

    function clearErrors() {
        valueInput.classList.remove('is-invalid');
        remarkInput.classList.remove('is-invalid');
        valueError.textContent = '';
        remarkError.textContent = '';
    }

    function resolveUpdateConfig(btn) {
        var type = btn.getAttribute('data-edit-type');
        var url = '';
        if (type === 'bullion_gold') {
            url = page.getAttribute('data-bullion-gold-url');
        } else if (type === 'bullion_silver') {
            url = page.getAttribute('data-bullion-silver-url');
        } else if (type === 'cash') {
            url = page.getAttribute('data-cash-url');
        } else if (type === 'bank') {
            var bankId = btn.getAttribute('data-bank-id');
            url = page.getAttribute('data-bank-url-template').replace('__BANK_ID__', encodeURIComponent(bankId));
        }
        return {
            url: url,
            field: btn.getAttribute('data-edit-field'),
            label: btn.getAttribute('data-edit-label'),
            unit: btn.getAttribute('data-edit-unit'),
            decimals: parseInt(btn.getAttribute('data-edit-decimals') || '2', 10),
            currentRaw: btn.getAttribute('data-edit-value') || '0'
        };
    }

    page.addEventListener('click', function (e) {
        var btn = e.target.closest('.ss-edit-btn');
        if (!btn) {
            return;
        }
        activeTrigger = btn;
        activeRequest = resolveUpdateConfig(btn);
        clearErrors();

        modalTitle.textContent = 'Update ' + activeRequest.label.replace(/\s*\([^)]*\)\s*$/, '');
        valueLabel.textContent = 'New ' + activeRequest.label;
        var currentNum = Number(activeRequest.currentRaw || 0);
        modalCurrent.textContent = activeRequest.unit === '\u20B9'
            ? fmtInr(currentNum)
            : fmtWt(currentNum) + ' gm';

        valueInput.value = activeRequest.currentRaw;
        remarkInput.value = '';
        btn.setAttribute('aria-expanded', 'true');
        modalEl.modal('show');
    });

    modalEl.on('shown.bs.modal', function () {
        valueInput.focus();
        valueInput.select();
    });

    modalEl.on('hidden.bs.modal', function () {
        if (activeTrigger) {
            activeTrigger.setAttribute('aria-expanded', 'false');
        }
        clearErrors();
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save';
        isSaving = false;
    });

    editForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (isSaving || !activeRequest || !activeRequest.url) {
            return;
        }

        clearErrors();
        var rawVal = String(valueInput.value || '').trim();
        var rawRemark = String(remarkInput.value || '').trim();
        var pattern = activeRequest.decimals === 3
            ? /^\d+(\.\d{1,3})?$/
            : /^\d+(\.\d{1,2})?$/;

        if (rawVal === '' || !pattern.test(rawVal)) {
            valueInput.classList.add('is-invalid');
            valueError.textContent = activeRequest.decimals === 3
                ? 'Enter a non-negative number with up to 3 decimal places.'
                : 'Enter a non-negative number with up to 2 decimal places.';
            valueInput.focus();
            return;
        }

        var payload = { remark: rawRemark || null };
        payload[activeRequest.field] = rawVal;

        isSaving = true;
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        $.ajax({
            url: activeRequest.url,
            method: 'PATCH',
            dataType: 'json',
            contentType: 'application/json; charset=UTF-8',
            data: JSON.stringify(payload),
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''
            }
        }).done(function (res) {
            if (res && res.summary) {
                applySummary(res.summary);
            }
            modalEl.modal('hide');
            setToast((res && res.message) || 'Updated successfully.', false);
        }).fail(function (xhr) {
            var json = xhr.responseJSON || {};
            if (xhr.status === 422 && json.errors) {
                var fieldErrors = json.errors[activeRequest.field];
                if (fieldErrors && fieldErrors.length) {
                    valueInput.classList.add('is-invalid');
                    valueError.textContent = fieldErrors[0];
                }
                if (json.errors.remark && json.errors.remark.length) {
                    remarkInput.classList.add('is-invalid');
                    remarkError.textContent = json.errors.remark[0];
                }
            } else {
                setToast(json.message || 'Could not update value. Please try again.', true);
            }
        }).always(function () {
            isSaving = false;
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save';
        });
    });

    // Initialize default pill position
    updatePill(page.getAttribute('data-view') || 'all');
})(window.jQuery);
