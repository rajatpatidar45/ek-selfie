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
                                            1 => 'Portrait Left (Standing)',
                                            2 => 'Portrait Right (Standing)',
                                            3 => 'Portrait Left (Sitting)',
                                            4 => 'Portrait Right (Sitting)',
                                            5 => 'Selfie Left',
                                            6 => 'Selfie Right',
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
                                        <span class="ms-2 text-muted" data-bs-toggle="tooltip" data-bs-placement="left" data-bs-html="true" title="1.mov → Portrait Left (Standing)<br>2.mov → Portrait Right (Standing)<br>3.mov → Portrait Left (Sitting)<br>4.mov → Portrait Right (Sitting)<br>5.mov → Selfie Left<br>6.mov → Selfie Right">
                                            <i class="fa fa-info-circle"></i>
                                        </span>
                                    </label>
                                    <div id="videoDropzone" class="video-dropzone">
                                        <input type="file"
                                            name="videos[]"
                                            id="videoFiles"
                                            class="video-dropzone-input @error('videos') is-invalid @enderror @error('videos.*') is-invalid @enderror"
                                            accept="video/quicktime,.mov">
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
                                        <span class="ms-2 text-muted" data-bs-toggle="tooltip" data-bs-placement="left" data-bs-html="true" title="1.png - Portrait Left (Standing)<br>2.png - Portrait Right (Standing)<br>3.png - Portrait Left (Sitting)<br>4.png - Portrait Right (Sitting)<br>5.png - Selfie Left<br>6.png - Selfie Right">
                                            <i class="fa fa-info-circle"></i>
                                        </span>
                                    </label>
                                    <div id="imageDropzone" class="video-dropzone">
                                        <input type="file"
                                            name="images[]"
                                            id="imageFiles"
                                            class="video-dropzone-input @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror"
                                            accept="image/png,.png">
                                        <div class="video-dropzone-title">Drop images here or click to upload</div>
                                        <div class="video-dropzone-sub">Name files 1.png to 6.png to map positions</div>
                                    </div>
                                    <div id="imageDropzoneList" class="video-dropzone-list"></div>
                                    <div id="imageDropzoneError" class="text-danger small mt-2" style="display:none;"></div>
                                    <span class="error invalid-feedback">@error('images') {{ $message }} @enderror</span>
                                    <span class="error invalid-feedback">@error('images.*') {{ $message }} @enderror</span>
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

            resetSubmitButton();

            $(window).on('pageshow', function() {
                resetSubmitButton();
            });

            $('.artist-form').on('submit', function() {
                const $btn = $(this).find('button[type="submit"]');
                $btn.prop('disabled', true);
                $btn.find('.spinner-border').removeClass('d-none');
                $btn.find('.submit-text').text('Updating...');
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
            const dropzone = document.getElementById('videoDropzone');
            const input = document.getElementById('videoFiles');
            const list = document.getElementById('videoDropzoneList');
            const errorBox = document.getElementById('videoDropzoneError');
            if (!dropzone || !input || !list) {
                return;
            }

            const showError = (message) => {
                if (!errorBox) {
                    return;
                }
                errorBox.textContent = message || '';
                errorBox.style.display = message ? 'block' : 'none';
            };

            const renderList = (files) => {
                list.innerHTML = '';
                if (!files || files.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'text-muted small';
                    empty.textContent = 'No files selected.';
                    list.appendChild(empty);
                    return;
                }

                Array.from(files).forEach((file) => {
                    const pill = document.createElement('div');
                    pill.className = 'video-dropzone-pill';
                    pill.textContent = file.name;
                    list.appendChild(pill);
                });
            };

            const validateFileNames = (files) => {
                if (!files || files.length === 0) {
                    return true;
                }
                const used = new Set();
                for (const file of Array.from(files)) {
                    const name = (file.name || '').trim();
                    const lower = name.toLowerCase();
                    if (!lower.endsWith('.mov')) {
                        showError('Use filenames 1.mov to 6.mov to map positions 1 to 6.');
                        return false;
                    }
                    const base = lower.replace(/\.mov$/, '').trim();
                    if (!/^\d+$/.test(base)) {
                        showError('Use filenames 1.mov to 6.mov to map positions 1 to 6.');
                        return false;
                    }
                    const pos = parseInt(base, 10);
                    if (pos < 1 || pos > 6) {
                        showError('Use filenames 1.mov to 6.mov to map positions 1 to 6.');
                        return false;
                    }
                    if (used.has(pos)) {
                        showError('Only one file per position is allowed. Please upload unique names 1 to 6.');
                        return false;
                    }
                    used.add(pos);
                }
                showError('');
                return true;
            };

            const setFiles = (files) => {
                if (!files || files.length === 0) {
                    renderList(files);
                    showError('');
                    return;
                }
                if (files.length > 1) {
                    showError('Only one file is allowed.');
                }
                const selectedFiles = Array.from(files).slice(0, 1);
                files = selectedFiles;
                if (!validateFileNames(files)) {
                    input.value = '';
                    renderList([]);
                    return;
                }
                showError('');
                const dt = new DataTransfer();
                Array.from(files).forEach((file) => dt.items.add(file));
                input.files = dt.files;
                renderList(input.files);
            };

            renderList(input.files);

            dropzone.addEventListener('click', () => input.click());
            input.addEventListener('change', () => {
                const selectedFiles = Array.from(input.files || []).slice(0, 1);
                if (selectedFiles.length > 1) {
                    showError('Only one file is allowed.');
                }
                if (validateFileNames(selectedFiles)) {
                    showError('');
                    renderList(selectedFiles);
                } else {
                    input.value = '';
                    renderList([]);
                }
                const dt = new DataTransfer();
                selectedFiles.forEach((file) => dt.items.add(file));
                input.files = dt.files;
            });
            dropzone.addEventListener('dragover', (event) => {
                event.preventDefault();
                dropzone.classList.add('dragover');
            });
            dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
            dropzone.addEventListener('drop', (event) => {
                event.preventDefault();
                dropzone.classList.remove('dragover');
                setFiles(event.dataTransfer.files);
            });
        })();
    </script>
    <script>
        (function() {
            const dropzone = document.getElementById('imageDropzone');
            const input = document.getElementById('imageFiles');
            const list = document.getElementById('imageDropzoneList');
            const errorBox = document.getElementById('imageDropzoneError');
            if (!dropzone || !input || !list) {
                return;
            }

            const showError = (message) => {
                if (!errorBox) {
                    return;
                }
                errorBox.textContent = message || '';
                errorBox.style.display = message ? 'block' : 'none';
            };

            const renderList = (files) => {
                list.innerHTML = '';
                if (!files || files.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'text-muted small';
                    empty.textContent = 'No files selected.';
                    list.appendChild(empty);
                    return;
                }

                Array.from(files).forEach((file) => {
                    const pill = document.createElement('div');
                    pill.className = 'video-dropzone-pill';
                    pill.textContent = file.name;
                    list.appendChild(pill);
                });
            };

            const validateFileNames = (files) => {
                if (!files || files.length === 0) {
                    return true;
                }
                const used = new Set();
                for (const file of Array.from(files)) {
                    const name = (file.name || '').trim();
                    const lower = name.toLowerCase();
                    if (!lower.endsWith('.png')) {
                        showError('Use filenames 1.png to 6.png to map positions 1 to 6.');
                        return false;
                    }
                    const base = lower.replace(/\.png$/, '').trim();
                    if (!/^\d+$/.test(base)) {
                        showError('Use filenames 1.png to 6.png to map positions 1 to 6.');
                        return false;
                    }
                    const pos = parseInt(base, 10);
                    if (pos < 1 || pos > 6) {
                        showError('Use filenames 1.png to 6.png to map positions 1 to 6.');
                        return false;
                    }
                    if (used.has(pos)) {
                        showError('Only one file per position is allowed. Please upload unique names 1 to 6.');
                        return false;
                    }
                    used.add(pos);
                }
                showError('');
                return true;
            };

            const setFiles = (files) => {
                if (!files || files.length === 0) {
                    renderList(files);
                    showError('');
                    return;
                }
                if (files.length > 1) {
                    showError('Only one file is allowed.');
                }
                const selectedFiles = Array.from(files).slice(0, 1);
                files = selectedFiles;
                if (!validateFileNames(files)) {
                    input.value = '';
                    renderList([]);
                    return;
                }
                showError('');
                const dt = new DataTransfer();
                Array.from(files).forEach((file) => dt.items.add(file));
                input.files = dt.files;
                renderList(input.files);
            };

            renderList(input.files);

            dropzone.addEventListener('click', () => input.click());
            input.addEventListener('change', () => {
                const selectedFiles = Array.from(input.files || []).slice(0, 1);
                if (selectedFiles.length > 1) {
                    showError('Only one file is allowed.');
                }
                if (validateFileNames(selectedFiles)) {
                    showError('');
                    renderList(selectedFiles);
                } else {
                    input.value = '';
                    renderList([]);
                }
                const dt = new DataTransfer();
                selectedFiles.forEach((file) => dt.items.add(file));
                input.files = dt.files;
            });
            dropzone.addEventListener('dragover', (event) => {
                event.preventDefault();
                dropzone.classList.add('dragover');
            });
            dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
            dropzone.addEventListener('drop', (event) => {
                event.preventDefault();
                dropzone.classList.remove('dragover');
                setFiles(event.dataTransfer.files);
                if (typeof window.updateVideoImagePairError === 'function') {
                    window.updateVideoImagePairError(event.dataTransfer.files);
                }
            });
        })();
    </script>
@endpush
