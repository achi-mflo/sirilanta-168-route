<div class="modal fade" id="emailModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="">
            @csrf
            <input type="hidden" name="booking_id" id="booking_id">
            <div class="modal-header">
                <h5 class="modal-title" id="backDropModalTitle">Send Email to <span id="customer_name"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col mb-4">
                        <label for="nameBackdrop" class="form-label">To Email</label>
                        <input type="text" id="customer_email" class="form-control" name="email" value="">
                    </div>
                </div>
                <div class="row">
                    <div class="col mb-4">
                        <label for="nameBackdrop" class="form-label">Message</label>
                        <x-form.float.textarea name="message" />
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="bt-send">Send</button>
            </div>
        </form>
    </div>
</div>
