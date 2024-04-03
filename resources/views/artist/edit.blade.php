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
    </style>
@endpush
@section('content')

<div class="col-12">
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('artist.update', [$artist->id]) }}" enctype="multipart/form-data" class="artist-form">
                @csrf
                <div class="row">
                    <div class="col-md-12">
                        <div class="card card-primary">
                            <div class="card-body">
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

                                        @php
                                            $is_team_enabled = \App\Utils\Helpers::GetSetting('app_team_enabled');
                                        @endphp

                                        @if ($is_team_enabled == 1)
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
                            </div>
                            <!-- /.card-body -->
                        </div>
                        <!-- /.card -->
                    </div>
                    <div class="col-md-12">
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
                    </div>

                </div>
            </form>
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
            html+= '<option value="{{$key}}">{{$language}}</option>'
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
@endpush
