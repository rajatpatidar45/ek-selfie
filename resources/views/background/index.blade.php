@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Backgrounds</div>
                <div class="card-tools">
                    <button class="btn theme-color mr-2" data-bs-toggle="modal"
                        data-bs-target="#createBackgroundModal">Create</button>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered datatable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Background Type</th>
                            <th>Render In</th>
                            <th>Background Image</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($response as $key => $background)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $background->name }}</td>
                                <td>{{ $background->camera_type }}</td>
                                <td>
                                    <span class="badge {{ $background->render_in_app ? 'bg-primary' : 'bg-secondary' }}">App</span>
                                    <span class="badge {{ $background->render_in_kiosk ? 'bg-primary' : 'bg-secondary' }}">Kiosk</span>
                                </td>
                                <td>
                                    <a data-fancybox='gallery' href="{{ $background->background_image_url }}">
                                        <img width='50' src="{{ $background->background_image_url }}"
                                            onError="this.src='/images/user_placeholder.png'" />
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route('media.edit', ['media' => $background->id]) }}"
                                        class="btn btn-sm btn-warning ediBackgroundBtn" data-bs-toggle="tooltip"
                                        title="Edit" data-id={{ $background->id }}>
                                        <i class="fa fa-edit"></i>
                                    </a>

                                    {{-- <button class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete"
                                        onclick="ConfirmForDelete('{{ route('media.delete', ['media' => $background->id]) }}')">
                                        <i class="fa fa-trash"></i>
                                    </button> --}}
                                    <form class="d-inline"
                                        action="{{ route('background.destroy', ['id' => $background->id]) }}"
                                        method="post">
                                        @method('DELETE')
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm deleteBackgroundBtn"><i
                                                class="fa fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach

                        @if (count($response) == 0)
                            <tr>
                                <td colspan="6" class="text-center">Data not found</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
                <div class="mt-2">
                    {{ $response->links() }}
                </div>
            </div>
        </div>
    </div>
    @include('utils.create_background_modal')
    @include('utils.edit_background_modal')
@endsection

@push('page_scripts')
    <script>
        $(document).ready(function() {
            let lastCreatePortraitRenderTargets = {
                app: true,
                kiosk: true,
            };

            let lastEditPortraitRenderTargets = {
                app: true,
                kiosk: true,
            };

            function syncCreateRenderTargets() {
                const cameraType = $('#camera_type').val();
                const isPortrait = cameraType === 'portrait';
                const isSelfie = cameraType === 'selfie';
                const hasType = isPortrait || isSelfie;

                $('.create-render-target-group').toggleClass('d-none', !hasType);

                if (isSelfie) {
                    lastCreatePortraitRenderTargets = {
                        app: $('#render_in_app').is(':checked'),
                        kiosk: $('#render_in_kiosk').is(':checked'),
                    };
                    $('#render_in_kiosk').prop('checked', false);
                } else if (isPortrait) {
                    $('#render_in_app').prop('checked', lastCreatePortraitRenderTargets.app);
                    $('#render_in_kiosk').prop('checked', lastCreatePortraitRenderTargets.kiosk);
                }

                $('#render_in_kiosk').prop('disabled', isSelfie);
            }

            function syncEditRenderTargets() {
                const cameraType = $('#editCameraType').val();
                const isPortrait = cameraType === 'portrait';
                const isSelfie = cameraType === 'selfie';
                const hasType = isPortrait || isSelfie;

                $('.edit-render-target-group').toggleClass('d-none', !hasType);

                if (isSelfie) {
                    lastEditPortraitRenderTargets = {
                        app: $('#editRenderInApp').is(':checked'),
                        kiosk: $('#editRenderInKiosk').is(':checked'),
                    };
                    $('#editRenderInKiosk').prop('checked', false);
                } else if (isPortrait) {
                    $('#editRenderInApp').prop('checked', lastEditPortraitRenderTargets.app);
                    $('#editRenderInKiosk').prop('checked', lastEditPortraitRenderTargets.kiosk);
                }

                $('#editRenderInKiosk').prop('disabled', isSelfie);
            }

            $(document).on('change', '#render_in_app, #render_in_kiosk', function() {
                if ($('#camera_type').val() === 'portrait') {
                    lastCreatePortraitRenderTargets = {
                        app: $('#render_in_app').is(':checked'),
                        kiosk: $('#render_in_kiosk').is(':checked'),
                    };
                }
            });

            $(document).on('change', '#editRenderInApp, #editRenderInKiosk', function() {
                if ($('#editCameraType').val() === 'portrait') {
                    lastEditPortraitRenderTargets = {
                        app: $('#editRenderInApp').is(':checked'),
                        kiosk: $('#editRenderInKiosk').is(':checked'),
                    };
                }
            });

            $(document).on('click', '.create-bg-lang-btn', function() {
                const selectedLang = $(this).data('bg-lang');
                $('#createBackgroundModal .create-bg-lang-btn').removeClass('active').attr('aria-selected',
                    'false');
                $(this).addClass('active').attr('aria-selected', 'true');
                $('#createBackgroundModal .create-bg-lang-fields').addClass('d-none');
                $('#createBackgroundModal .create-bg-lang-fields[data-bg-lang="' + selectedLang + '"]')
                    .removeClass('d-none');
            });

            $(document).on('click', '.edit-bg-lang-btn', function() {
                const selectedLang = $(this).data('bg-lang');
                $('#editBackgroundModal .edit-bg-lang-btn').removeClass('active').attr('aria-selected',
                    'false');
                $(this).addClass('active').attr('aria-selected', 'true');
                $('#editBackgroundModal .edit-bg-lang-fields').addClass('d-none');
                $('#editBackgroundModal .edit-bg-lang-fields[data-bg-lang="' + selectedLang + '"]')
                    .removeClass('d-none');
            });

            $('#createBackgroundModal').on('shown.bs.modal', function() {
                lastCreatePortraitRenderTargets = {
                    app: $('#render_in_app').is(':checked'),
                    kiosk: $('#render_in_kiosk').is(':checked'),
                };
                $('#createBackgroundModal .create-bg-lang-btn').removeClass('active').attr('aria-selected',
                    'false');
                $('#createBackgroundModal .create-bg-lang-btn[data-bg-lang="en"]').addClass('active').attr(
                    'aria-selected', 'true');
                $('#createBackgroundModal .create-bg-lang-fields').addClass('d-none');
                $('#createBackgroundModal .create-bg-lang-fields[data-bg-lang="en"]').removeClass('d-none');
                syncCreateRenderTargets();
            });

            $(document).on('change', '#camera_type', syncCreateRenderTargets);
            $(document).on('change', '#editCameraType', syncEditRenderTargets);

            //create background
            $(document).on('click', '.createBackgroundBtn', function(event) {
                console.log('clicked createBackgroundBtn');
                event.preventDefault();
                let $btn = $(this);
                $btn.prop('disabled', true);
                $btn.data('original-text', $btn.html());
                $btn.html(
                    `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...`
                );
                let form = $('#createBackgroundForm');
                // let formData = form.serialize();
                let formData = new FormData(form[0]); // ✅ handles files too
                formData.set('status', $('#status').is(':checked') ? 1 : 0);
                formData.set('render_in_app', $('#render_in_app').is(':checked') ? 1 : 0);
                formData.set('render_in_kiosk', $('#render_in_kiosk').is(':checked') ? 1 : 0);
                console.log(formData);
                $.ajax({
                    url: "{{ route('background.store') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        console.log('Response:', response);
                        console.log('hidding background modal');
                        $('#createBackgroundModal').modal('hide');
                        const delay = 2000;
                        if (response.status === 'true') {
                            Swal.fire({
                                icon: 'success',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D', // Green background for success
                                color: '#fff', // White text color
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D', // Red background for error
                                color: '#fff', // White text color
                            }).then(() => {
                                location.reload();
                            });
                        }
                    },
                    error: function(error) {
                        console.log('Error:', error);
                        var errors = error.responseJSON.errors;
                        $('#createBackgroundForm').find('.error').text('');
                        $.each(errors, function(field, messages) {
                            var inputField = $('#' + field);
                            console.log('inputField:', inputField);
                            if (inputField.length) {
                                // inputField.next('.error').text(messages[0]);
                                inputField.closest('.form-group').find('.error').first().text(messages[0]);
                                // inputField.closest('.error').text(messages[0]);
                                // inputField.closest('.select-image-wrapper, .form-group').find('.error').first().text(messages[0]);
                            } else {
                                console.log('No input field found for ID:', field);
                            }
                        });
                    },
                    complete: function() {
                        // ✅ Always restore button no matter success or error
                        $btn.prop('disabled', false);
                        $btn.html($btn.data('original-text'));
                    }
                });
            });

            //fetching data of the selected id to show in edit modal
            $(document).on('click', '.ediBackgroundBtn', function(event) {
                console.log('ediBackgroundBtn clicked.');
                event.preventDefault();
                let id = $(this).attr('data-id');
                console.log('id', id);
                $.ajax({
                    url: "{{ route('background.edit', ['id' => '_id_']) }}".replace('_id_', id),
                    type: 'GET',
                    success: function(response) {
                        console.log('response', response);
                        if (response.status == 'true') {
                            $('#editId').val(response.data.id);
                            $('#editName').val(response.data.name);
                            $('#editMessage').val(response.data.message ?? '');
                            $('#editFrName').val(response.data.fr_name ?? '');
                            $('#editNlName').val(response.data.nl_name ?? '');
                            $('#editDeName').val(response.data.de_name ?? '');
                            $('#editFrMessage').val(response.data.fr_message ?? '');
                            $('#editNlMessage').val(response.data.nl_message ?? '');
                            $('#editDeMessage').val(response.data.de_message ?? '');
                            $('#editStatus').prop('checked', response.data.is_active == 1);
                            $('#editRenderInApp').prop('checked', response.data.render_in_app == 1);
                            $('#editRenderInKiosk').prop('checked', response.data.render_in_kiosk == 1);
                            lastEditPortraitRenderTargets = {
                                app: response.data.render_in_app == 1,
                                kiosk: response.data.render_in_kiosk == 1,
                            };
                            $('#imagePreview2').attr('src', response.data.background_image_url);
                            $('select[name="editCameraType"]').val(response.data.camera_type);
                            $('#editBackgroundModal .edit-bg-lang-btn').removeClass('active').attr(
                                'aria-selected', 'false');
                            $('#editBackgroundModal .edit-bg-lang-btn[data-bg-lang="en"]').addClass(
                                'active').attr('aria-selected', 'true');
                            $('#editBackgroundModal .edit-bg-lang-fields').addClass('d-none');
                            $('#editBackgroundModal .edit-bg-lang-fields[data-bg-lang="en"]')
                                .removeClass('d-none');
                            syncEditRenderTargets();
                            $('#editBackgroundModal').modal('show');
                        } else {
                            console.log('Error:', response.message);
                        }
                    },
                    error: function(error) {
                        console.log('Error:', error);
                    }
                })
            });

            //updating the background
            $(document).on('click', '.updateBackgroundBtn', function(event) {
                console.log('updateBackgroundBtn clicked.');
                let $btn = $(this);
                $btn.prop('disabled', true);
                $btn.data('original-text', $btn.html());
                $btn.html(
                    `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...`
                );
                // let formData = $('#editTokenForm').serialize();
                let form = $('#editBackgroundForm');
                let formData = new FormData(form[0]); // ✅ handles files too
                formData.set('editStatus', $('#editStatus').is(':checked') ? 1 : 0);
                formData.set('editRenderInApp', $('#editRenderInApp').is(':checked') ? 1 : 0);
                formData.set('editRenderInKiosk', $('#editRenderInKiosk').is(':checked') ? 1 : 0);
                console.log('Data:', formData);
                $.ajax({
                    url: "{{ route('background.update') }}",
                    type: 'POST',
                    data: formData,
                    processData: false, // prevent jQuery from transforming FormData into a query string
                    contentType: false, // let the browser set the correct Content-Type (multipart/form-data)
                    success: function(response) {
                        console.log('Response:', response);
                        const delay = 2000;
                        $('#editBackgroundModal').modal('hide');
                        if (response.status === 'true') {
                            Swal.fire({
                                    icon: 'success',
                                    title: response.message,
                                    timer: delay,
                                    toast: true,
                                    position: 'top-end',
                                    showConfirmButton: false,
                                    timerProgressBar: true,
                                    background: '#6C757D',
                                    color: '#fff',
                                })
                                .then(() => {
                                    location.reload();
                                });
                        } else {
                            Swal.fire({
                                    icon: 'error',
                                    title: response.message,
                                    timer: delay,
                                    toast: true,
                                    position: 'top-end',
                                    showConfirmButton: false,
                                    timerProgressBar: true,
                                    background: '#6C757D',
                                    color: '#fff',
                                })
                                .then(() => {
                                    location.reload();
                                });
                        }
                    },
                    error: function(error) {
                        console.log('Error:', error);
                        var errors = error.responseJSON.errors;
                        $('#editBackgroundForm').find('.error').text('');
                        $.each(errors, function(field, messages) {
                            var inputField = $('#' + field);
                            if (inputField.length) {
                                inputField.next('.error').text(messages[0]);
                            } else {
                                console.log('No input field found for ID:', field);
                            }
                        });
                    },
                    complete: function() {
                        // ✅ Always restore button no matter success or error
                        $btn.prop('disabled', false);
                        $btn.html($btn.data('original-text'));
                    }
                })
            })

            //destroy shop
            $(document).on('click', '.deleteBackgroundBtn', function(event) {
                console.log('clicked deleteBackgroundBtn');
                event.preventDefault();
                let form = $(this).closest('form');
                swal.fire({
                    title: 'Are you sure?',
                    text: "Do you want to delete this background?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete Background!'
                }).then((response) => {
                    if (response.isConfirmed) {
                        form.submit();
                    }
                })
            });

        });
    </script>
@endpush
