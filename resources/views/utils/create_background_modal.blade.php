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
                        <div class="form-group create-image-input text-center col-12">
                            <div class="select-image-wrapper col-12 mt-3 d-flex flex-column align-items-center">
                                <x-image-input name="background_image" preview="imagePreview1" id="background_image"
                                    src="/images/image_placeholder.png" />
                                <h6 class="mt-3 mb-0">Background Image</h6>
                            </div>
                            <span class="error"></span>
                        </div>
                        {{-- <div class="form-group create-image-input text-center col-6">
                            <div class="select-image-wrapper col-12 mt-3 d-flex flex-column align-items-center">
                                <x-image-input name="thumbnail_image" preview="imagePreview2" id="thumbnail_image"
                                    src="/images/image_placeholder.png" />
                                <h6 class="mt-3 mb-0">Thumbnail Image</h6>
                            </div>
                            <span class="error"></span>
                        </div> --}}
                    </div>
                    {{-- <div class="row">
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
                        <div
                            class="form-check form-switch form-group d-flex justify-content-center col-6 align-items-center">
                            <input class="form-check-input template-status" role="switch" type="checkbox"
                                id="status" name="status">
                        </div>
                    </div> --}}
                    <div class="card-body pb-1">
                        @php
                            $bgLanguages = [
                                'en' => 'English',
                                'fr' => 'Français',
                                'nl' => 'Nederlands',
                                'de' => 'German',
                            ];
                        @endphp
                        <ul class="nav nav-pills selfie-tabs gap-2 mb-3 create-bg-lang-tabs" role="tablist">
                            @foreach ($bgLanguages as $langKey => $langLabel)
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link create-bg-lang-btn {{ $langKey === 'en' ? 'active' : '' }}"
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
                                    <label for="camera_type">Background type</label>
                                    <select id="camera_type" class="form-select @error('camera_type') is-invalid @enderror"
                                        name="camera_type" required>
                                        <option value="" disabled selected>Select background type</option>
                                        <option value="portrait">Portrait</option>
                                        <option value="selfie">Selfie</option>
                                    </select>
                                    <span class="error"></span>
                                </div>
                            </div>
                            <div class="col-12 create-render-target-group d-none">
                                <div class="form-group col-12 pl-2">
                                    <label class="mb-1">Render in</label>
                                    <div class="d-flex gap-3 pl-1">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="render_in_app"
                                                name="render_in_app" checked>
                                            <label class="form-check-label" for="render_in_app">App</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="render_in_kiosk"
                                                name="render_in_kiosk" checked>
                                            <label class="form-check-label" for="render_in_kiosk">Kiosk</label>
                                        </div>
                                    </div>
                                    <span class="error" id="createRenderTargetError"></span>
                                </div>
                            </div>
                            <div class="col-12">
                                @foreach ($bgLanguages as $langKey => $langLabel)
                                    @php
                                        $nameField = $langKey === 'en' ? 'name' : $langKey . '_name';
                                        $messageField = $langKey === 'en' ? 'message' : $langKey . '_message';
                                        $langShort = strtoupper($langKey);
                                    @endphp
                                    <div class="create-bg-lang-fields {{ $langKey === 'en' ? '' : 'd-none' }}"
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
                            <span class="error"></span>
                            <div class="form-check form-switch form-group d-flex justify-content-center col-12 align-items-center">
                                <input class="form-check-input template-status" role="switch" type="checkbox" id="status" name="status">
                            </div>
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
