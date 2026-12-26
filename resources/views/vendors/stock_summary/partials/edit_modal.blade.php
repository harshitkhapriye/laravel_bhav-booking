<div class="modal fade ss-modal" id="ssEditModal" tabindex="-1" role="dialog" aria-labelledby="ssEditModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content ss-modal-content">
            <form id="ssEditForm" novalidate>
                <div class="modal-header ss-modal-header">
                    <h5 class="modal-title ss-modal-title" id="ssEditModalTitle">Update Value</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body ss-modal-body">
                    <div class="ss-modal-current">
                        <span>Current value</span>
                        <strong class="ss-num" id="ssEditCurrentValue">0</strong>
                    </div>

                    <div class="form-group mb-2">
                        <label for="ssEditValueInput" class="ss-modal-label" id="ssEditValueLabel">New value</label>
                        <input type="text"
                               inputmode="decimal"
                               class="form-control ss-modal-input ss-num"
                               id="ssEditValueInput"
                               name="value"
                               autocomplete="off"
                               required>
                        <div class="invalid-feedback d-block" id="ssEditValueError" role="alert"></div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="ssEditRemarkInput" class="ss-modal-label">Remark <span class="text-muted">(optional)</span></label>
                        <input type="text"
                               class="form-control ss-modal-input"
                               id="ssEditRemarkInput"
                               name="remark"
                               maxlength="255"
                               placeholder="Reason for update...">
                        <div class="invalid-feedback d-block" id="ssEditRemarkError" role="alert"></div>
                    </div>
                </div>

                <div class="modal-footer ss-modal-footer">
                    <button type="button" class="btn btn-sm btn-light ss-btn-cancel" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm ss-btn-save" id="ssEditSaveBtn">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
