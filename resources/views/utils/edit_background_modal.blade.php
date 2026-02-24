<div class="modal fade" id="editBackgroundModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit</h4>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editBackgroundForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="editId" id="editId">
                    <div class="row">
                        <div class="form-group create-image-input">
                            <div class="select-image-wrapper col-12 mt-3 d-flex flex-column align-items-center">
                                <x-image-input name="editLogo" preview="imagePreview2" id="editLogo"
                                    src="/images/image_placeholder.png" />
                                <h6 class="mt-3 mb-0">Background Image</h6>
                            </div>
                            <span class="error"></span>
                        </div>
                    </div>
                    <div class="card-body pb-1">
                        <div class="row">
                            <div class="form-group col-6">
                                <label for="editName">Name</label>
                                <input type="text" class="form-control" id="editName"
                                    placeholder="Enter background name" name="editName">
                                <span class="error"></span>
                            </div>
                            <div class="form-group col-6">
                                <label>Camera type</label>
                                <select class="form-select @error('camera_type') is-invalid @enderror"
                                    name="editCameraType" required>
                                    <option value="" disabled>Select camera type</option>
                                    <option value="portrait">Portrait</option>
                                    <option value="selfie">Selfie</option>
                                </select>
                                <span class="error"></span>
                            </div>
                            <div class="form-group col-12 mt-2">
                                <label for="editMessage">Display Message</label>
                                <textarea class="form-control" id="editMessage" name="editMessage" rows="1"
                                    placeholder="Enter message (optional)"></textarea>
                                <span class="error"></span>
                            </div>
                            <div
                                class="form-check form-switch form-group d-flex justify-content-center col-12 align-items-center">
                                <input class="form-check-input template-status" role="switch" type="checkbox"
                                    id="editStatus" name="editStatus">
                            </div>
                            <span class="error"></span>
                        </div>
                    </div>
                    <div class="form-group text-center">
                        <button class="btn btn-sm btn-primary updateBackgroundBtn">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
