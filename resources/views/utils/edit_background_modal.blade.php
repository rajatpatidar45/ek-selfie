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
                        @php
                            $bgLanguages = [
                                'en' => 'English',
                                'fr' => 'Français',
                                'nl' => 'Nederlands',
                                'de' => 'German',
                            ];
                            $editNameFields = [
                                'en' => 'editName',
                                'fr' => 'editFrName',
                                'nl' => 'editNlName',
                                'de' => 'editDeName',
                            ];
                            $editMessageFields = [
                                'en' => 'editMessage',
                                'fr' => 'editFrMessage',
                                'nl' => 'editNlMessage',
                                'de' => 'editDeMessage',
                            ];
                        @endphp
                        <ul class="nav nav-pills selfie-tabs gap-2 mb-3 edit-bg-lang-tabs" role="tablist">
                            @foreach ($bgLanguages as $langKey => $langLabel)
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link edit-bg-lang-btn {{ $langKey === 'en' ? 'active' : '' }}"
                                        data-bg-lang="{{ $langKey }}" type="button" role="tab"
                                        aria-selected="{{ $langKey === 'en' ? 'true' : 'false' }}">
                                        {{ $langLabel }}
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                        <div class="row">
                            <div class="col-12">
                                <div class="form-group col-12">
                                    <label for="editCameraType">Camera type</label>
                                    <select id="editCameraType" class="form-select @error('camera_type') is-invalid @enderror"
                                        name="editCameraType" required>
                                        <option value="" disabled>Select camera type</option>
                                        <option value="portrait">Portrait</option>
                                        <option value="selfie">Selfie</option>
                                    </select>
                                    <span class="error"></span>
                                </div>
                            </div>
                            <div class="col-12 edit-render-target-group d-none">
                                <div class="form-group col-12 pl-2">
                                    <label class="mb-1">Render in</label>
                                    <div class="d-flex gap-3 pl-1">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="editRenderInApp"
                                                name="editRenderInApp">
                                            <label class="form-check-label" for="editRenderInApp">App</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="editRenderInKiosk"
                                                name="editRenderInKiosk">
                                            <label class="form-check-label" for="editRenderInKiosk">Kiosk</label>
                                        </div>
                                    </div>
                                    <span class="error" id="editRenderTargetError"></span>
                                </div>
                            </div>
                            <div class="col-12">
                                @foreach ($bgLanguages as $langKey => $langLabel)
                                    @php
                                        $nameField = $editNameFields[$langKey];
                                        $messageField = $editMessageFields[$langKey];
                                        $langShort = strtoupper($langKey);
                                    @endphp
                                    <div class="edit-bg-lang-fields {{ $langKey === 'en' ? '' : 'd-none' }}"
                                        data-bg-lang="{{ $langKey }}">
                                        <div class="form-group col-12">
                                            <label for="{{ $nameField }}">Name ({{ $langShort }})</label>
                                            <input type="text" class="form-control" id="{{ $nameField }}"
                                                placeholder="Enter background name" name="{{ $nameField }}">
                                            <span class="error"></span>
                                        </div>
                                        <div class="form-group col-12 mt-2">
                                            <label for="{{ $messageField }}">Display Message ({{ $langShort }})</label>
                                            <textarea class="form-control" id="{{ $messageField }}" name="{{ $messageField }}" rows="1"
                                                placeholder="Enter message (optional)"></textarea>
                                            <span class="error"></span>
                                        </div>
                                    </div>
                                @endforeach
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
