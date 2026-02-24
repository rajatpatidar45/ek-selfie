<div class="modal fade" id="createBackgroundModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Create</h4>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="createBackgroundForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="form-group create-image-input text-center">
                            <div class="select-image-wrapper col-12 mt-3 d-flex flex-column align-items-center">
                                <x-image-input name="background_image" preview="imagePreview1" id="background_image"
                                    src="/images/image_placeholder.png" />
                                <h6 class="mt-3 mb-0">Background Image</h6>
                            </div>
                            <span class="error"></span>
                        </div>
                    </div>
                    <div class="card-body pb-1">
                        <div class="row">
                            <div class="form-group col-6">
                                <label for="name">Name</label>
                                <input type="text" class="form-control" id="name"
                                    placeholder="Enter background name" name="name">
                                <span class="error"></span>
                            </div>
                            <div class="form-group col-6">
                                <label>Camera type</label>
                                <select class="form-select @error('camera_type') is-invalid @enderror"
                                    name="camera_type" required>
                                    <option value="" disabled>Select camera type</option>
                                    <option value="portrait">Portrait</option>
                                    <option value="selfie">Selfie</option>
                                </select>
                                <span class="error"></span>
                            </div>
                            <div class="form-group col-12 mt-2">
                                <label for="message">Display Message</label>
                                <textarea class="form-control" id="message" name="message" rows="1"
                                    placeholder="Enter message (optional)"></textarea>
                                <span class="error"></span>
                            </div>
                            <div
                                class="form-check form-switch form-group d-flex justify-content-center col-12 align-items-center">
                                <input class="form-check-input template-status" role="switch" type="checkbox"
                                    id="status" name="status">
                            </div>
                            <span class="error"></span>
                        </div>
                    </div>
                    <div class="form-group text-center">
                        <button class="btn btn-sm btn-primary createBackgroundBtn">Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
