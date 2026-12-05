{{-- NEW ADDITION (myapp10): Phase 5 Receive from Karigar & Bill & Deliver Modals --}}
<div class="modal fade" id="receiveFromKarigarModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <form id="receiveFromKarigarForm" class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            @csrf
            <div class="modal-header border-0 bg-light">
                <h6 class="modal-title font-weight-bold"><i class="fa fa-box-open mr-2 text-success"></i> Receive from Karigar <span id="rcv_order_unique" class="text-primary"></span></h6>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="rcv_order_id">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-2">
                        <thead class="thead-light">
                            <tr>
                                <th>Pick</th>
                                <th>Item</th>
                                <th>Gross (g)</th>
                                <th>Less (g)</th>
                                <th>Wastage (g)</th>
                                <th>Fine (g)</th>
                                <th>Labour (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="rcv_items_tbody"></tbody>
                    </table>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Remark</label>
                    <input type="text" id="rcv_remark" class="form-control form-control-sm" placeholder="Optional receive remark">
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" id="rcv_submit_btn" class="btn btn-sm btn-success font-weight-bold">Confirm Receive</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="billDeliverModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="billDeliverForm" class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            @csrf
            <div class="modal-header border-0 bg-light">
                <h6 class="modal-title font-weight-bold"><i class="fa fa-receipt mr-2 text-success"></i> Bill &amp; Deliver <span id="bill_order_unique" class="text-primary"></span></h6>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="bill_order_id">
                <input type="hidden" id="bill_request_token">
                <div class="row mb-2 small">
                    <div class="col-6"><strong>Customer:</strong> <span id="bill_cust_name">-</span></div>
                    <div class="col-6 text-right"><strong>Items + Misc:</strong> ₹<span id="bill_gross_total">0.00</span></div>
                    <div class="col-6"><strong>Advance Adjusted:</strong> ₹<span id="bill_adv_adj">0.00</span></div>
                    <div class="col-6 text-right"><strong id="bill_bal_label">Net Balance:</strong> <span id="bill_net_balance" class="text-danger font-weight-bold">₹0.00</span></div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Discount (₹)</label>
                        <input type="number" step="0.01" min="0" id="bill_discount" class="form-control form-control-sm" value="0">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Cash Paid (₹)</label>
                        <input type="number" step="0.01" min="0" id="bill_cash_paid" class="form-control form-control-sm" value="0">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Online Paid (₹)</label>
                        <input type="number" step="0.01" min="0" id="bill_online_paid" class="form-control form-control-sm" value="0">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Online Bank</label>
                        <select id="bill_bank_id" class="form-control form-control-sm">
                            <option value="">-- Select Bank --</option>
                            @foreach(\App\Models\Banking::where('shop_id', (int) config('shop.id', 1))->where('is_active', true)->orderBy('name')->get() as $bk)
                                <option value="{{ $bk->id }}">{{ $bk->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Remark</label>
                        <input type="text" id="bill_remark" class="form-control form-control-sm" placeholder="Delivery remark">
                    </div>
                </div>
                {{-- NEW ADDITION (myapp10): explicit refund opt-in when balance is negative --}}
                <div class="form-check mb-0">
                    <input type="checkbox" class="form-check-input" id="bill_allow_refund" value="1">
                    <label class="form-check-label small font-weight-bold text-warning" for="bill_allow_refund">Allow refund (negative balance)</label>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" id="bill_submit_btn" class="btn btn-sm btn-success font-weight-bold">Confirm Bill &amp; Deliver</button>
            </div>
        </form>
    </div>
</div>

<script>
$(function () {
    $(document).on('click', '.ju-receive-open', function () {
        var orderId = $(this).data('order-id');
        var orderUnique = $(this).data('order-unique') || '';
        $('#rcv_order_id').val(orderId);
        $('#rcv_order_unique').text(orderUnique ? '#' + orderUnique : '');
        $('#rcv_items_tbody').html('<tr><td colspan="7" class="text-center py-3"><i class="fa fa-spinner fa-spin"></i> Loading items...</td></tr>');
        $('#receiveFromKarigarModal').modal('show');

        $.get("{{ route('vendor.orders.karigars.samples') }}", { order_ids: orderId }, function (res) {
            var rows = (res && res.samples ? res.samples : []).filter(function (s) { return s.status === 'in_process'; });
            if (!rows.length) {
                $('#rcv_items_tbody').html('<tr><td colspan="7" class="text-center text-muted py-3">No in-process items remaining.</td></tr>');
                return;
            }
            var html = rows.map(function (s) {
                return '<tr data-item-id="' + s.id + '">'
                    + '<td class="text-center"><input type="checkbox" class="rcv-pick" checked></td>'
                    + '<td><strong>' + $('<div>').text(s.product_name).html() + '</strong><br><small class="text-muted">Qty ' + (s.qty || 1) + ' · ' + s.touch + '%</small></td>'
                    + '<td><input type="number" step="0.001" class="form-control form-control-sm rcv-gross" value="' + (parseFloat(s.gross_wt) || 0).toFixed(3) + '"></td>'
                    + '<td><input type="number" step="0.001" class="form-control form-control-sm rcv-less" value="' + (parseFloat(s.less_wt) || 0).toFixed(3) + '"></td>'
                    + '<td><input type="number" step="0.001" class="form-control form-control-sm rcv-wastage" value="' + (parseFloat(s.wastage_per) || 0).toFixed(3) + '"></td>'
                    + '<td><input type="number" step="0.001" class="form-control form-control-sm rcv-fine" value="' + (parseFloat(s.fine_wt) || 0).toFixed(3) + '"></td>'
                    + '<td><input type="number" step="0.01" class="form-control form-control-sm rcv-labour" value="' + (parseFloat(s.labor_charge) || 0).toFixed(2) + '"></td>'
                    + '</tr>';
            }).join('');
            $('#rcv_items_tbody').html(html);
        });
    });

    $('#receiveFromKarigarForm').on('submit', function (e) {
        e.preventDefault();
        var orderId = $('#rcv_order_id').val();
        var items = [];
        $('#rcv_items_tbody tr').each(function () {
            if ($(this).find('.rcv-pick').is(':checked')) {
                items.push({
                    order_item_id: $(this).data('item-id'),
                    received_gross_wt: $(this).find('.rcv-gross').val(),
                    received_less_wt: $(this).find('.rcv-less').val(),
                    wastage_gm: $(this).find('.rcv-wastage').val(),
                    received_fine_wt: $(this).find('.rcv-fine').val(),
                    labour_paid: $(this).find('.rcv-labour').val()
                });
            }
        });
        if (!items.length) {
            window.toastr && toastr.warning('Select at least one item to receive.');
            return;
        }
        var $btn = $('#rcv_submit_btn').prop('disabled', true);
        $.ajax({
            url: '{{ route("vendor.orders.receive", ":id") }}'.replace(':id', orderId),
            type: 'POST',
            data: { _token: '{{ csrf_token() }}', items: items, remark: $('#rcv_remark').val() },
            success: function (res) {
                $('#receiveFromKarigarModal').modal('hide');
                window.toastr && toastr.success((res && res.message) || 'Received from karigar.');
                if (typeof window.changeEntries === 'function') window.changeEntries();
                else window.location.reload();
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not receive items.';
                window.toastr && toastr.error(msg);
            },
            complete: function () { $btn.prop('disabled', false); }
        });
    });

    function recalcBillModal() {
        var gross = parseFloat($('#billDeliverModal').data('gross-total')) || 0;
        var adv = parseFloat($('#billDeliverModal').data('adv-adj')) || 0;
        var disc = parseFloat($('#bill_discount').val()) || 0;
        var cash = parseFloat($('#bill_cash_paid').val()) || 0;
        var online = parseFloat($('#bill_online_paid').val()) || 0;
        var rawBal = gross - disc - adv - cash - online;
        if (rawBal < 0) {
            $('#bill_bal_label').text('Refund:');
            $('#bill_net_balance').removeClass('text-danger').addClass('text-warning').text('Refund ₹' + Math.abs(rawBal).toFixed(2));
        } else {
            $('#bill_bal_label').text('Net Balance:');
            $('#bill_net_balance').removeClass('text-warning').addClass('text-danger').text('₹' + rawBal.toFixed(2));
        }
    }

    $(document).on('click', '.ju-bill-deliver-btn', function (e) {
        e.preventDefault();
        var orderId = $(this).data('bill-order-id');
        var rowData = {};
        try { rowData = JSON.parse($(this).closest('tr.jp-row').attr('data-row') || '{}'); } catch (err) {}
        var total = parseFloat(rowData.total) || 0;
        var due = parseFloat(rowData.due) || 0;
        var adv = Math.max(0, total - due);
        $('#bill_order_id').val(orderId);
        $('#bill_order_unique').text(rowData.u ? '#' + rowData.u : '');
        $('#bill_cust_name').text(rowData.cust || 'Customer');
        $('#bill_request_token').val('bill-' + orderId + '-' + Date.now());
        $('#billDeliverModal').data('gross-total', total).data('adv-adj', adv);
        $('#bill_gross_total').text(total.toFixed(2));
        $('#bill_adv_adj').text(adv.toFixed(2));
        $('#bill_discount').val('0');
        $('#bill_cash_paid').val(due > 0 ? due.toFixed(2) : '0');
        $('#bill_online_paid').val('0');
        $('#bill_bank_id').val('');
        $('#bill_remark').val('');
        $('#bill_allow_refund').prop('checked', false);
        recalcBillModal();
        $('#billDeliverModal').modal('show');
    });

    $('#bill_discount, #bill_cash_paid, #bill_online_paid').on('input', recalcBillModal);

    $('#billDeliverForm').on('submit', function (e) {
        e.preventDefault();
        var orderId = $('#bill_order_id').val();
        var $btn = $('#bill_submit_btn').prop('disabled', true);
        $.ajax({
            url: '{{ route("vendor.orders.bill.store", ":id") }}'.replace(':id', orderId),
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                discount: $('#bill_discount').val(),
                cash_paid: $('#bill_cash_paid').val(),
                online_paid: $('#bill_online_paid').val(),
                bank_id: $('#bill_bank_id').val(),
                remark: $('#bill_remark').val(),
                allow_refund: $('#bill_allow_refund').is(':checked') ? 1 : 0,
                request_token: $('#bill_request_token').val()
            },
            success: function (res) {
                $('#billDeliverModal').modal('hide');
                window.toastr && toastr.success((res && res.message) || 'Order billed and delivered.');
                if (res && res.print_url) {
                    window.open(res.print_url, '_blank');
                }
                if (typeof window.changeEntries === 'function') window.changeEntries();
                else window.location.reload();
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not bill order.';
                window.toastr && toastr.error(msg);
            },
            complete: function () { $btn.prop('disabled', false); }
        });
    });
});
</script>
