<div class="modal fade" id="confirmDeleteModal" tabindex="-1" role="dialog" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <form id="deleteForm" method="POST" action="">
                @csrf
                <div class="modal-header border-0 pb-1 pt-3 px-4">
                    <h6 class="modal-title font-weight-bold text-danger" id="confirmDeleteModalLabel">
                        <i class="fa fa-shield-alt mr-1"></i> Confirm Deletion
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 pt-2 pb-3">
                    <p class="small text-muted mb-3 mpin-subtitle">Are you sure? Enter 4-digit M-PIN to confirm deletion.</p>
                    <div class="form-group mb-1">
                        <label for="delete_mpin_input" class="small font-weight-bold text-dark">M-PIN</label>
                        <input type="password"
                               id="delete_mpin_input"
                               name="mpin"
                               class="form-control text-center font-weight-bold"
                               placeholder="Enter 4-6 digit M-PIN"
                               minlength="4"
                               maxlength="6"
                               inputmode="numeric"
                               autocomplete="off"
                               required>
                        {{-- NEW ADDITION (myapp10): inline error banner for M-PIN / delete failures --}}
                        <div id="delete_mpin_error" class="text-danger small font-weight-bold mt-2" style="display:none;"></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-3 px-4">
                    <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="confirmDeleteSubmitBtn" class="btn btn-sm btn-danger font-weight-bold">Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    $(function () {
        $('#confirmDeleteModal').on('shown.bs.modal', function () {
            $('#delete_mpin_error').hide().text('');
            $('#delete_mpin_input').val('').trigger('focus');
        });

        // NEW ADDITION (myapp10): submit delete via AJAX to handle 200/422/429 cleanly without full page error
        $('#deleteForm').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var action = $form.attr('action');
            if (!action) return;

            var $btn = $('#confirmDeleteSubmitBtn');
            var $err = $('#delete_mpin_error');
            $err.hide().text('');
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-1"></i> Deleting...');

            $.ajax({
                url: action,
                type: 'POST',
                dataType: 'json',
                data: $form.serialize(),
                success: function (res) {
                    $('#confirmDeleteModal').modal('hide');
                    if (typeof toastr !== 'undefined') {
                        toastr.success((res && res.message) || 'Order deleted successfully.');
                    }
                    if (typeof window.deselectAll === 'function') {
                        window.deselectAll();
                    }
                    if (typeof window.changeEntries === 'function') {
                        window.changeEntries();
                    } else {
                        window.location.reload();
                    }
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not delete order.';
                    $err.text(msg).show();
                    if (typeof toastr !== 'undefined') {
                        toastr.error(msg);
                    }
                    $('#delete_mpin_input').val('').trigger('focus');
                },
                complete: function () {
                    $btn.prop('disabled', false).text('Confirm Delete');
                }
            });
        });
    });
</script>
