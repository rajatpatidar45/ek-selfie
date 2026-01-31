@extends('layouts.app')
@push('page_css')
<style>
    .append_image{
    gap:5px;
   
}
.label-file {
    font-family: sans-serif;
    background: var(--secondary-color);
    padding: 10px 30px;
    border: 2px solid var(--secondary-color);
    border-radius: 3px;
    color: #fff;
    cursor: pointer;
    transition: all 0.2s;
    padding: 7px;
}
label.mb-2.mt-2.facingmode{
    font-size: 13px;
    text-align: left;
}
    .video-dropzone{
    border:2px dashed #b8c2d0;
    background:#f8fafc;
    border-radius:10px;
    padding:20px;
    text-align:center;
    cursor:pointer;
    transition:all 0.2s ease-in-out;
}
.video-dropzone.dragover{
    border-color:var(--secondary-color);
    background:#eef5ff;
}
.video-dropzone-input{
    display:none;
}
.video-dropzone-title{
    font-weight:600;
    color:#2b2f38;
}
.video-dropzone-sub{
    font-size:12px;
    color:#6c7684;
}
.video-dropzone-list{
    margin-top:12px;
    display:flex;
    flex-wrap:wrap;
    gap:8px;
}
.video-dropzone-pill{
    background:#eef1f5;
    border:1px solid #d6dde8;
    border-radius:16px;
    padding:6px 10px;
    font-size:12px;
    color:#2b2f38;
    display:flex;
    align-items:center;
    gap:6px;
}
.video-dropzone-remove{
    border:0;
    background:transparent;
    color:#b51f1f;
    font-size:12px;
    line-height:1;
    cursor:pointer;
}
.video-dropzone-remove:hover{
    color:#8f1515;
}
.video-action-buttons{
    display:flex;
    gap:6px;
}
.video-action-buttons .input-group-text{
    width:34px;
    height:34px;
    padding:0;
    display:flex;
    align-items:center;
    justify-content:center;
}
.tooltip-inner{
    max-width: 5rem;
}
</style>
@endpush
@php
    use Illuminate\Support\Facades\Storage;
@endphp
@section('content')

<div class="col-12">
    <div class="card">
        <div class="card-body">
            @php
                $videoResults = session('video_results') ?? [];
                $hasFailedVideo = collect($videoResults)->contains(function ($result) {
                    return ($result['status'] ?? null) === 'failed';
                });
            @endphp
            @if ($hasFailedVideo)
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <strong>Video upload results:</strong>
                    <ul class="mb-0">
                        @foreach ($videoResults as $position => $result)
                            @if (($result['status'] ?? null) === 'failed')
                            <li>
                                Position {{ $position }}:
                                <span class="text-danger">
                                    {{ $result['message'] }}
                                </span>
                            </li>
                            @endif
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <form method="post" action="{{ route('artist.update', [$artist->id]) }}" enctype="multipart/form-data" class="artist-form">
                @csrf
                <div class="row">
                    <div class="col-md-12">
                        <div class="row align-items-center">
                            <div class="col-3">
                                <div class="form-group">
                                    <label for="person_name">Person name</label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                        placeholder="Enter Person Name"
                                        name="name"
                                        id="person_name"
                                        value="{{ $artist->name }}"
                                    />
                                    @error('name')
                                        <div> <span class="error">*{{ $message }}</span></div>
                                    @enderror
                                </div>

                                @if (count($teams) == 1)
                                <input type="hidden" name="team_id" value="{{ $teams[0]->id }}" />
                                @else
                                <div class="form-group">
                                    <label for="person_name">Select team</label>
                                    <select class="form-select" name="team_id">
                                        <option value="">Select team</option>
                                        @foreach ($teams as $team)
                                            <option value="{{ $team->id }}" {{ $artist->team_id == $team->id ? 'selected' : '' }}>{{ $team->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                    
                                @endif

                                <x-checkbox-component name="is_active" checked="{{ $artist->is_active }}">
                                    Active
                                </x-checkbox-component>
                            </div>

                            <div class="col-3 text-center">
                                <x-select-image-component name="thumbnail" url="{{ $artist->thumbnail }}">
                                    Artist Thumbnail
                                </x-select-image-component>
                            </div>

                            <div class="col-3 text-center">
                                <x-select-image-component name="background_thumbnail" url="{{ $artist->background_thumbnail }}">
                                    Background (Hover) Thumbnail
                                </x-select-image-component>
                            </div>

                            <div class="col-3 text-center">
                                <x-select-image-component name="tshirt_thumbnail" url="{{ $artist->tshirt_thumbnail }}">
                                    T-shirt Thumbnail
                                </x-select-image-component>
                            </div>
                        </div>

                        <div class="card mt-4">
                            <div class="card-body">
                                <h5>Artist Videos</h5>
                                <p class="text-muted mb-4">
                                    Upload videos by filename (1 to 6). Updating a video deletes all related combinations.
                                </p>
                                <div class="row">
                                    @php
                                        $videoLabels = [
                                            1 => 'Portrait Position 1',
                                            2 => 'Portrait Position 2',
                                            3 => 'Portrait Position 3',
                                            4 => 'Portrait Position 4',
                                            5 => 'Selfie Position 1',
                                            6 => 'Selfie Position 2',
                                        ];
                                    @endphp
                                    @foreach (range(1, 6) as $position)
                                        @php
                                            $video = $videos[$position] ?? null;
                                            $label = $videoLabels[$position] ?? "Video {$position}";
                                        @endphp
                                        <div class="col-md-4 mb-3">
                                            <div class="border rounded p-3 h-100">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <strong>{{ $label }}</strong>
                                                    @if ($video && $video->url)
                                                        <div class="video-action-buttons">
                                                            <button type="button" class="input-group-text videoPreview" data-asset="{{ url(Storage::url($video->url)) }}">
                                                                <i class="fa fa-eye"></i>
                                                            </button>
                                                            <button type="button" class="input-group-text text-danger" onclick="ConfirmForDelete('{{ route('videos.delete', ['video' => $video->id]) }}')">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="small text-muted">
                                                    @if ($video && $video->url)
                                                        <div>Video uploaded.</div>
                                                    @else
                                                        <div>No video uploaded yet.</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="form-group mt-3">
                                    <label>
                                        Upload videos (MOV only)
                                        <span class="ms-2 text-muted" data-bs-toggle="tooltip" data-bs-placement="left" data-bs-html="true" title="1.mov - Portrait Position 1<br>2.mov - Portrait Position 2<br>3.mov - Portrait Position 3<br>4.mov - Portrait Position 4<br>5.mov - Selfie Position 1<br>6.mov - Selfie Position 2">
                                            <i class="fa fa-info-circle"></i>
                                        </span>
                                    </label>
                                    <div id="videoDropzone" class="video-dropzone">
                                        <input type="file"
                                            name="videos[]"
                                            id="videoFiles"
                                            class="video-dropzone-input @error('videos') is-invalid @enderror @error('videos.*') is-invalid @enderror"
                                            accept="video/quicktime,.mov"
                                            multiple>
                                        <div class="video-dropzone-title">Drop videos here or click to upload</div>
                                        <div class="video-dropzone-sub">Name files 1.mov to 6.mov to map positions</div>
                                    </div>
                                    <div id="videoDropzoneList" class="video-dropzone-list"></div>
                                    <div id="videoDropzoneError" class="text-danger small mt-2" style="display:none;"></div>
                                    <span class="error invalid-feedback">@error('videos') {{ $message }} @enderror</span>
                                    <span class="error invalid-feedback">@error('videos.*') {{ $message }} @enderror</span>
                                </div>
                                <div class="form-group mt-4">
                                    <label>
                                        Upload images (PNG only)
                                        <span class="ms-2 text-muted" data-bs-toggle="tooltip" data-bs-placement="left" data-bs-html="true" title="1.png - Portrait Position 1<br>2.png - Portrait Position 2<br>3.png - Portrait Position 3<br>4.png - Portrait Position 4<br>5.png - Selfie Position 1<br>6.png - Selfie Position 2">
                                            <i class="fa fa-info-circle"></i>
                                        </span>
                                    </label>
                                    <div id="imageDropzone" class="video-dropzone">
                                        <input type="file"
                                            name="images[]"
                                            id="imageFiles"
                                            class="video-dropzone-input @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror"
                                            accept="image/png,.png"
                                            multiple>
                                        <div class="video-dropzone-title">Drop images here or click to upload</div>
                                        <div class="video-dropzone-sub">Name files 1.png to 6.png to map positions</div>
                                    </div>
                                    <div id="imageDropzoneList" class="video-dropzone-list"></div>
                                    <div id="imageDropzoneError" class="text-danger small mt-2" style="display:none;"></div>
                                    <span class="error invalid-feedback">@error('images') {{ $message }} @enderror</span>
                                    <span class="error invalid-feedback">@error('images.*') {{ $message }} @enderror</span>
                                </div>
                                <div id="mediaUploadResults" class="alert alert-info mt-3" style="display:none;">
                                    <strong>Upload results:</strong>
                                    <ul class="mb-0" id="mediaUploadResultsList"></ul>
                                </div>
                            </div>
                        </div>

                        <div class="row justify-content-center mt-4">
                            <div class="col-2">
                                <button class="main-btn" type="submit">
                                    <span class="submit-text">Update</span>
                                    <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                    {{-- <div class="col-md-12">
                        <div class="card card-secondary">
                            <div class="card-body">
                                <p>Edit template</p>
                                <div class="row append_image">
                                    @foreach ($images as $i => $image)
                                        <div class="col-sm-2 justify-content-center mt-5">
                                            <span class="remove_image"><i class="fa fa-close"
                                                    style="font-size:24px; color:red;"></i></span>
                                            <div class="artist_asset text-center">
                                                <div id="img-preview{{ $i }}"><img
                                                        src="{{ !empty($image) ? '/storage/' . $image->fullimage : '/images/placeholder-portrait-9-16.jpeg' }}"
                                                        class="img_size" />
                                                </div>
                                                <input type="file" class="choose-file artist-images old_image_replace"
                                                    id="artist-image{{ $i }}" accept="image/*"
                                                    name="{{ \App\Utils\Constants::ARTIST_IMAGES }}[]">
                                                <input type="hidden" name="assest_id[]" value="{{ $image->id }}">
                                                <input type="hidden" name="image_link[]" value="{{ $image->fullimage }}"
                                                    class="old_image_link">

                                                <label for="artist-image{{ $i }}" class="mb-2 mt-2 label-file ">Choose
                                                    File</label>

                                                <div class="group-of-dropdown-artist">  
                                                    <label class="mb-2 mt-2 facingmode">Face mode</label> 
                                                    <select class="form-control m-auto"
                                                        name="{{ \App\Utils\Constants::ARTIST_FACINGMODE }}[]">
                                                        <option value="user" {{ $image->facingmode == 'user' ? 'selected' : ' ' }}>
                                                            User
                                                        </option>
                                                        <option value="environment"
                                                            {{ $image->facingmode == 'environment' ? 'selected' : ' ' }}>Environment
                                                        </option>
                                                    </select>
                                                </div>

                                                <div class="group-of-dropdown-artist">  
                                                    <label class="mb-2 mt-2 facingmode">Language</label> 
                                                    <select class="form-control facingmode m-auto"
                                                        name="{{ \App\Utils\Constants::LANGUAGES_SELECT }}[]">
                                                        @foreach (\App\Utils\Constants::LANGUAGES as $key=>$language )
                                                        <option value="{{$key}}" {{$key == $image->locale ? 'selected' : ''}}>{{$language}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>



                                                @error(\App\Utils\Constants::ARTIST_IMAGES)
                                                    <div> <span class="error">*{{ $message }}</span></div>
                                                @enderror
                                            </div>

                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="text-center mb-3">
                                <button class="btn btn-dark btn-sm add_image theme-color" type="button">Add more</button>
                            </div>
                            <!-- /.card-body -->
                        </div>
                        <!-- /.card -->
                        <!-- /.card -->
                        <div class="row justify-content-center">
                            <div class="col-2">
                                <button class="main-btn">Save artist</button>
                            </div>
                        </div>
                    </div> --}}

                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="videoPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-lg">
        <div class="modal-content">
            <div class="modal-body preview-video-wapper">
                <video class="video-preview-ifrem" autoplay controls muted src=''></video>
            </div>
        </div>
    </div>
</div>
@endsection
@push('page_scripts')
    <script type="text/javascript">
        $('#artist-image').change(function() {
            const chooseFile = document.getElementById("artist-image");
            const imgPreview = document.getElementById("img-preview-app");
            getImgData(chooseFile, imgPreview);
        });

        artist_images = document.getElementsByClassName('artist-images');

        function images_load() {
            Array.from(artist_images).forEach((artist_image, key) => {
                $('#artist-image' + key).change(function() {
                    const chooseFile = artist_image
                    const imgPreview = document.getElementById("img-preview" + key);
                    getImgData(chooseFile, imgPreview);
                });
            })
        }
        images_load();

        function getImgData(chooseFile, imgPreview) {
            const files = chooseFile.files[0];
            if (files) {
                const fileReader = new FileReader();
                fileReader.readAsDataURL(files);
                fileReader.addEventListener("load", function() {
                    imgPreview.style.display = "block";
                    imgPreview.innerHTML = '<img src="' + this.result + '" class="img_size"/>';
                });
            }
        }

        $('.add_image').click(function() {
            var number = $('.artist-images').length;

            var html =
                '<div class="col-sm-2 justify-content-center mt-5"><span class="remove_image"><i class="fa fa-close" style="font-size:24px; color:red;"></i></span><div class="artist_asset text-center"><div id = "img-preview' +
                number + '" >';
            html += '<img src ="/images/placeholder-portrait-9-16.jpeg" class = "img_size" />';
            html +=
                '</div>  <input type = "file" class = "choose-file artist-images" ';
            html +=
                'id = "artist-image' + number +
                '" accept = "image/*" name = "{{ \App\Utils\Constants::ARTIST_IMAGES }}[]" >';

            html +=
                '<label for = "artist-image' + number +
                '"class = "mb-2 mt-2 " > Choose File </label><div class="group-of-dropdown-artist"><label class="mb-2 mt-2 facingmode">Face mode</label><select class="form-control" name="{{ \App\Utils\Constants::ARTIST_FACINGMODE }}[]"><option value="user" selected>User</option><option value="environment">Environment</option></select></div>';
             
            html+= '<div class="group-of-dropdown-artist">';  
            html+= '<label class="mb-2 mt-2 facingmode">Language</label>'; 
            html+= '<select class="form-control facingmode m-auto" name="{{ \App\Utils\Constants::LANGUAGES_SELECT }}[]">'
            html+= '@foreach (\App\Utils\Constants::LANGUAGES as $key=>$language )'
            html+= '<option value="{{$key}}">{{$language["name"]}}</option>'
            html+= '@endforeach'
            html+= '</select>'
            html+= '</div></div></div>'

            $('.append_image').append(html);
            images_load();
        })

        $(document).on('click', '.remove_image', function() {
            $(this).parent().remove();
        });

        /** old image rplace when new added */
        $('.old_image_replace').change(function() {

            if ($(this).get(0).files.length === 1) {
                var removed = $(this).siblings('.old_image_link').remove();
                if (removed)
                    console.log('removed');

            }
        })
    </script>
    <script>
        $(document).ready(function() {
            $('body').on('click', '.videoPreview', function() {
                const url = $(this).attr('data-asset');
                $('#videoPreviewModal video').attr('src', url);
                $('#videoPreviewModal').modal('show');
            });
            $("#videoPreviewModal").on('hidden.bs.modal', function() {
                $("#videoPreviewModal video").attr("src", "");
            });
            $('[data-bs-toggle="tooltip"]').tooltip();

            const resetSubmitButton = () => {
                const $btn = $('.artist-form').find('button[type="submit"]');
                $btn.prop('disabled', false);
                $btn.find('.spinner-border').addClass('d-none');
                $btn.find('.submit-text').text('Update');
            };
            window.resetArtistSubmitButton = resetSubmitButton;

            resetSubmitButton();

            $(window).on('pageshow', function() {
                resetSubmitButton();
            });
        });

        function ConfirmForDelete(url) {
            Swal.fire({
                title: "Are you sure?",
                text: "This will delete the video and all related combinations.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, delete it!"
            }).then((result) => {
                if (result.isConfirmed) {
                    const _token = "{{ csrf_token() }}";
                    $.ajax({
                        url: url,
                        type: "POST",
                        data: {_token},
                        success: function(res){
                            const message = res && res.message ? res.message : "Video deleted successfully";
                            Swal.fire("Deleted!", message, "success").then(() => {
                                window.location.reload();
                            });
                        },
                        error: function(){
                            Swal.fire("Something went wrong!", "", "error");
                        }
                    })
                }
            });
        }
    </script>
    <script>
        (function() {
            const state = {
                videos: {},
                images: {},
            };
            const existingVideoPositions = new Set(@json($videos->keys()->values()));
            const uploadUrl = "{{ route('artist.uploadMedia', [$artist->id]) }}";
            const csrfToken = $('input[name="_token"]').val();

            const parsePosition = (fileName, extension) => {
                const name = (fileName || '').trim();
                const lower = name.toLowerCase();
                const suffix = '.' + extension;
                if (!lower.endsWith(suffix)) {
                    return null;
                }
                const base = lower.slice(0, -suffix.length).trim();
                if (!/^\d+$/.test(base)) {
                    return null;
                }
                const position = parseInt(base, 10);
                if (position < 1 || position > 6) {
                    return null;
                }
                return position;
            };

            const showError = (kind, message) => {
                const errorBox = document.getElementById(kind === 'video' ? 'videoDropzoneError' : 'imageDropzoneError');
                if (!errorBox) {
                    return;
                }
                errorBox.textContent = message || '';
                errorBox.style.display = message ? 'block' : 'none';
            };

            const renderList = (kind) => {
                const list = document.getElementById(kind === 'video' ? 'videoDropzoneList' : 'imageDropzoneList');
                if (!list) {
                    return;
                }
                list.innerHTML = '';
                const files = state[kind + 's'];
                const positions = Object.keys(files)
                    .map((pos) => parseInt(pos, 10))
                    .sort((a, b) => a - b);

                if (positions.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'text-muted small';
                    empty.textContent = 'No files selected.';
                    list.appendChild(empty);
                    return;
                }

                positions.forEach((position) => {
                    const pill = document.createElement('div');
                    pill.className = 'video-dropzone-pill';
                    pill.dataset.position = position;
                    pill.dataset.kind = kind;
                    const name = document.createElement('span');
                    name.textContent = files[position].name;
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'video-dropzone-remove';
                    remove.dataset.position = position;
                    remove.dataset.kind = kind;
                    remove.setAttribute('aria-label', `Remove ${files[position].name}`);
                    remove.textContent = '×';
                    pill.appendChild(name);
                    pill.appendChild(remove);
                    list.appendChild(pill);
                });
            };

            const addFiles = (kind, files) => {
                if (!files || files.length === 0) {
                    renderList(kind);
                    showError(kind, '');
                    return;
                }
                const extension = kind === 'video' ? 'mov' : 'png';
                const target = state[kind + 's'];
                let hasError = false;
                Array.from(files).forEach((file) => {
                    const position = parsePosition(file.name, extension);
                    if (!position) {
                        showError(kind, `Use filenames 1.${extension} to 6.${extension} to map positions 1 to 6.`);
                        hasError = true;
                        return;
                    }
                    if (target[position]) {
                        showError(kind, 'Only one file per position is allowed. Please upload unique names 1 to 6.');
                        hasError = true;
                        return;
                    }
                    target[position] = file;
                });

                if (!hasError) {
                    showError(kind, '');
                }
                renderList(kind);
            };

            const setupDropzone = (kind) => {
                const dropzone = document.getElementById(kind === 'video' ? 'videoDropzone' : 'imageDropzone');
                const input = document.getElementById(kind === 'video' ? 'videoFiles' : 'imageFiles');
                if (!dropzone || !input) {
                    return;
                }

                dropzone.addEventListener('click', () => input.click());
                input.addEventListener('change', () => {
                    addFiles(kind, input.files);
                    input.value = '';
                });
                dropzone.addEventListener('dragover', (event) => {
                    event.preventDefault();
                    dropzone.classList.add('dragover');
                });
                dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
                dropzone.addEventListener('drop', (event) => {
                    event.preventDefault();
                    dropzone.classList.remove('dragover');
                    addFiles(kind, event.dataTransfer.files);
                    input.value = '';
                });
            };

            const setupRemoveHandler = (kind) => {
                const list = document.getElementById(kind === 'video' ? 'videoDropzoneList' : 'imageDropzoneList');
                if (!list) {
                    return;
                }
                list.addEventListener('click', (event) => {
                    const button = event.target.closest('.video-dropzone-remove');
                    if (!button) {
                        return;
                    }
                    const position = parseInt(button.dataset.position, 10);
                    if (!Number.isInteger(position)) {
                        return;
                    }
                    delete state[kind + 's'][position];
                    renderList(kind);
                    showError(kind, '');
                });
            };

            setupDropzone('video');
            setupDropzone('image');
            setupRemoveHandler('video');
            setupRemoveHandler('image');

            const getPositionsToUpload = () => {
                const positions = new Set();
                Object.keys(state.videos).forEach((pos) => positions.add(parseInt(pos, 10)));
                Object.keys(state.images).forEach((pos) => positions.add(parseInt(pos, 10)));
                return Array.from(positions).sort((a, b) => a - b);
            };

            const validatePairs = (positions) => {
                for (const position of positions) {
                    const hasVideo = !!state.videos[position];
                    const hasImage = !!state.images[position];
                    if (hasVideo && !hasImage) {
                        showError('video', `PNG image required for video position ${position}.`);
                        return false;
                    }
                    if (!hasVideo && hasImage && !existingVideoPositions.has(position)) {
                        showError('image', `Video for position ${position} does not exist yet.`);
                        return false;
                    }
                }
                showError('video', '');
                showError('image', '');
                return true;
            };

            const updateSubmitButton = (text) => {
                const $btn = $('.artist-form').find('button[type="submit"]');
                $btn.prop('disabled', true);
                $btn.find('.spinner-border').removeClass('d-none');
                $btn.find('.submit-text').text(text);
            };

            const renderUploadResults = (results) => {
                const container = document.getElementById('mediaUploadResults');
                const list = document.getElementById('mediaUploadResultsList');
                if (!container || !list) {
                    return;
                }
                list.innerHTML = '';
                if (!results || results.length === 0) {
                    container.style.display = 'none';
                    return;
                }

                results.forEach((result) => {
                    const item = document.createElement('li');
                    const label = result.position ? `Position ${result.position}` : 'Upload';
                    item.textContent = `${label}: ${result.message}`;
                    list.appendChild(item);
                });
                container.style.display = 'block';
            };

            const uploadPosition = (position) => {
                const formData = new FormData();
                formData.append('_token', csrfToken);
                formData.append('position', position);
                if (state.videos[position]) {
                    formData.append('video', state.videos[position]);
                }
                if (state.images[position]) {
                    formData.append('image', state.images[position]);
                }

                return new Promise((resolve, reject) => {
                    $.ajax({
                        url: uploadUrl,
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            resolve(response);
                        },
                        error: function(xhr) {
                            const message = xhr && xhr.responseJSON && xhr.responseJSON.message
                                ? xhr.responseJSON.message
                                : (xhr && xhr.status ? `Upload failed (HTTP ${xhr.status}).` : 'Upload failed.');
                            reject(message);
                        },
                    });
                });
            };

            const uploadAll = async (positions) => {
                const results = [];
                for (let index = 0; index < positions.length; index += 1) {
                    const position = positions[index];
                    updateSubmitButton(`Uploading ${index + 1}/${positions.length}...`);
                    try {
                        const response = await uploadPosition(position);
                        results.push({
                            position,
                            status: response && response.status ? response.status : 'uploaded',
                            message: response && response.message ? response.message : 'Uploaded successfully.',
                        });
                        delete state.videos[position];
                        delete state.images[position];
                    } catch (message) {
                        results.push({
                            position,
                            status: 'failed',
                            message: message || 'Upload failed.',
                        });
                    }
                }
                return results;
            };

            $('.artist-form').on('submit.artistUpload', async function(event) {
                const positions = getPositionsToUpload();
                if (positions.length === 0) {
                    const $btn = $(this).find('button[type="submit"]');
                    $btn.prop('disabled', true);
                    $btn.find('.spinner-border').removeClass('d-none');
                    $btn.find('.submit-text').text('Updating...');
                    return;
                }

                event.preventDefault();
                if (!validatePairs(positions)) {
                    if (typeof window.resetArtistSubmitButton === 'function') {
                        window.resetArtistSubmitButton();
                    }
                    return;
                }

                try {
                    const results = await uploadAll(positions);
                    const failed = results.filter((item) => item.status === 'failed');
                    if (failed.length > 0) {
                        renderUploadResults(results);
                        if (typeof window.resetArtistSubmitButton === 'function') {
                            window.resetArtistSubmitButton();
                        }
                        renderList('video');
                        renderList('image');
                        return;
                    }

                    renderUploadResults([]);
                } catch (message) {
                    showError('video', message);
                    if (typeof window.resetArtistSubmitButton === 'function') {
                        window.resetArtistSubmitButton();
                    }
                    return;
                }

                renderList('video');
                renderList('image');

                updateSubmitButton('Updating...');
                const $form = $(this);
                $form.off('submit.artistUpload');
                $form.trigger('submit');
            });
        })();
    </script>
@endpush
