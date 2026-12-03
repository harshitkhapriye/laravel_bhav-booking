<div class="modal fade" id="custo_modal" tabindex="-1" role="dialog" aria-labelledby="custoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <form id="custo_plus_form" method="POST" action="{{ route('customers.store') }}" autocomplete="off">
                @csrf
                <div class="modal-header border-0 pb-2 pt-3 px-4">
                    <h5 class="modal-title font-weight-bold text-dark" id="custoModalLabel">
                        <i class="fa fa-user-plus text-primary mr-2"></i> Add Party / Customer
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-2">
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-muted">Party Type</label>
                        <select name="party_type" id="custo_modal_party_type" class="form-control">
                            <option value="CUSTOMER" selected>Customer</option>
                            <option value="SUPPLIER">Supplier</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-muted">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="custo_modal_name" class="form-control" maxlength="100" placeholder="Enter full name" required>
                        <small class="text-danger d-block mt-1" id="name_error"></small>
                    </div>
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-muted">Mobile Number (10 digits) <span class="text-danger">*</span></label>
                        <input type="tel" name="mobile" id="mobile" class="form-control" maxlength="10" inputmode="numeric" placeholder="10 digit mobile" required oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)">
                        <small class="text-danger d-block mt-1" id="mobile_error"></small>
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold text-muted">City / Town</label>
                        <input type="text" name="city" id="custo_modal_city" class="form-control" maxlength="50" placeholder="City (optional)">
                        <small class="text-danger d-block mt-1" id="city_error"></small>
                    </div>
                    <div id="process_wait" class="small text-primary font-weight-bold" style="display: none;">
                        <i class="fa fa-spinner fa-spin mr-1"></i> Saving party...
                    </div>
                </div>
                <div class="modal-footer border-0 pt-1 pb-3 px-4">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Save Party</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    window.setinputnametocustomodal = function (inputEl) {
        var raw = $.trim($(inputEl).val() || '');
        if (!raw) {
            return;
        }
        var digits = raw.replace(/\D/g, '');
        if (/^\d{10}$/.test(digits) && digits.length >= raw.replace(/\s+/g, '').length - 2) {
            $('#mobile').val(digits);
            $('#custo_modal_name').val('');
        } else {
            var cleanedName = raw.replace(/^[^/]*\//, '').replace(/\s*-\s*[+\d][\d\s]*$/, '').trim();
            $('#custo_modal_name').val(cleanedName || raw);
        }
    };

    window.resetcustoform = function (keepClosed) {
        var form = document.getElementById('custo_plus_form');
        if (form) {
            form.reset();
        }
        $('#custo_plus_form .is-invalid').removeClass('is-invalid');
        $('#custo_plus_form small.text-danger').html('');
        $('#process_wait').hide();
        if (keepClosed) {
            $('#custo_modal').modal('hide');
        }
    };

    window.success_sweettoatr = function (message) {
        if (typeof toastr !== 'undefined') {
            toastr.success(message || 'Saved successfully');
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'success', title: message || 'Saved successfully', timer: 1800, showConfirmButton: false });
        }
    };

    $(function () {
        $('#custo_plus_form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $form.find("button[type='submit']");
            $form.find('.is-invalid').removeClass('is-invalid');
            $form.find('small.text-danger').html('');
            $btn.prop('disabled', true);
            $('#process_wait').show();

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                headers: { 'Accept': 'application/json' },
                success: function (res) {
                    var detail = {
                        custo: {
                            id: res.id,
                            num: res.customer_no || ('CUST-' + res.id),
                            name: res.name,
                            contact: res.mobile || ''
                        },
                        type: (res.party_type === 'SUPPLIER') ? 's' : 'c'
                    };
                    document.dispatchEvent(new CustomEvent('customerformsubmit', { detail: detail }));
                },
                error: function (xhr) {
                    var payload = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
                    if (payload.errors) {
                        document.dispatchEvent(new CustomEvent('customerformsubmit', { detail: { errors: payload.errors } }));
                    } else {
                        document.dispatchEvent(new CustomEvent('customerformsubmit', { detail: { error: payload.message || 'Could not save customer.' } }));
                    }
                }
            });
        });
    });
</script>
