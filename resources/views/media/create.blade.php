@extends('layouts.app')

@section('content')
<div class="col-8 m-auto">
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('media.store') }}" enctype="multipart/form-data" class="row" id="media_form">
                @csrf
                <div class="col-8">
                    <div class="row">
                        <div class="col-lg-6 col-md-6 col-12 form-group">
                            <label>Media name</label>
                            <input type="text" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" name="name" placeholder="Enter Media name" />
                            <span class="error invalid-feedback">@error('name') {{ $message }} @enderror</span>
                        </div> 

                        <div class="col-lg-6 col-md-6 col-12 form-group">
                            <label>Capture from second</label>
                            <input type="number" value="{{ old('capture_second') }}" class="form-control @error('capture_second') is-invalid @enderror" name="capture_second" placeholder="Enter seconds" />
                            <span class="error invalid-feedback">@error('capture_second') {{ $message }} @enderror</span>

                        </div>

                        <div class="col-lg-3 col-md-3 col-12 form-group">
                            <x-checkbox-component name="is_active" checked="{{ true }}">
                                Active
                            </x-checkbox-component>
                        </div>
                        
                        <div class="col-lg-3 col-md-3 col-12 form-group">
                            <label>Camera type</label>
                            <select class="form-select @error('camera_type') is-invalid @enderror" name="camera_type" required>
                                <option value="" disabled>Select camera type</option>
                                <option value="portrait">Portrait</option>
                                <option value="selfie">Selfie</option>
                            </select>
                            <span class="error invalid-feedback">@error('camera_type') {{ $message }} @enderror</span>

                        </div>

                        <div class="col-lg-6 col-md-6 col-12 form-group hand-type-col d-none">
                            <label>Hand type</label>
                            <select class="form-select @error('hand_type') is-invalid @enderror" name="hand_type">
                                <option value="">Select hand type</option>
                                <option value="left">Left hand</option>
                                <option value="right">Right hand</option>
                            </select>
                            <span class="error invalid-feedback">@error('hand_type') {{ $message }} @enderror</span>                    
                        </div>
                    </div>
                </div>
                <div class="col-4 text-center">
                    <x-select-image-component name="overlay_image" url="https://dummyimage.com/200x300/cecece/000000&text=2:3+Ratio">
                        Overlay image
                    </x-select-image-component>
                </div>


                {{-- <div class="col-lg-6 col-md-6 col-12 form-group">
                    <label>Team</label>
                    <select class="form-select @error('team_id') is-invalid @enderror" name="team_id">
                        <option value="">Select Team</option>
                        @foreach ($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </select>
                    @error('team_id')
                        <span class="error invalid-feedback">{{ $message }}</span>
                    @enderror
                </div> --}}

                <div class="col-12 form-group">
                    <label>Select Players</label>
                    <select class="select2 form-select @error('players') is-invalid @enderror" name="players[]" multiple="multiple" required>
                        @foreach ($artists as $artist)
                            <option value="{{ $artist->id }}{{ $artist->name }}">{{ $artist->name }}</option>
                        @endforeach
                    </select>
                    <span class="error invalid-feedback">@error('players') {{ $message }} @enderror</span>
                </div>

                <div class="col-2 form-group text-center">
                    <label> Video  language</label>
                </div>
                <div class="col-5 form-group text-center">
                    <label> Webm Video for Android</label>
                </div>
                <div class="col-5 form-group text-center">
                    <label> Mp4 Video for IOS</label>
                </div>

                @foreach ($languages as $lang)
                    <div class="row mb-3">
                        <div class="col-2 text-center form-group">
                            <input type="text" name="asset_locale[]" class="form-control" value="{{ $lang  }}" readonly />
                        </div>
                        <div class="col-5 text-center mb-3 form-group asset_media">
                            <div class="input-group @error('asset.{{$lang}}.webm') is-invalid @enderror">
                                <input type="text" class="video-input form-control" name="assets_webm[{{$lang}}]" placeholder="Webm Cloudinary URL for Android" />
                                <div class="input-group-text upload-widget" data-video-type="webm">
                                    Upload
                                </div>
                                <span class="error invalid-feedback">@error('asset.{{$lang}}.webm') {{ $message }} @enderror</span>
                            </div>
                        </div>
                        <div class="col-5 text-center mb-0 form-group asset_media_ios">
                            <div class="input-group @error('asset.{{$lang}}.mp4') is-invalid @enderror">
                                <input type="text" class="video-input form-control" name="assets_mp4[{{$lang}}]" placeholder="Mp4 Cloudinary URL for IOS" />
                                <div class="input-group-text upload-widget" data-video-type="mp4">
                                    Upload
                                </div>
                                <span class="error invalid-feedback">@error('asset.{{$lang}}.mp4') {{ $message }} @enderror</span>
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="form-group text-center mt-3">
                    <button type="submit" class="btn main-btn">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        Submit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('page_scripts')
    <script>
        $(document).ready(function() {
            $(function() {
                $('.select2').select2();
            });

            $('body').on('change','select[name="camera_type"]', function(e){
                const val = $(this).val();
                if(val === 'portrait'){
                    $('.hand-type-col').addClass('d-none');
                }else if(val === 'selfie'){
                    $('.hand-type-col').removeClass('d-none');
                }
            })

            // $('body').on('submit', '#media_form', function(e){
            //     e.preventDefault();
                
            //     const action = $(this).attr('action');
            //     var formData = new FormData(this);
            //     const submitButton = $(this).find('button[type="submit"]')
            //     submitButton.attr('disabled', 'disabled');
            //     $.ajax({
            //         beforeSend: function (xhr){
            //             xhr.setRequestHeader("Accept","application/json");
            //         }, 
            //         // headers: {
            //         //     "Accept": "application/json"
            //         // },
            //         type: 'post',
            //         url : action,
            //         data: formData,
            //         contentType: false, // NEEDED, DON'T OMIT THIS (requires jQuery 1.6+)
            //         processData: false,
            //         success: function(res){
            //             window.location.href = res.redirect
            //         },
            //         error: function(err){
            //             submitButton.removeAttr('disabled');

            //             if(err.status === 422){
                           
            //                 const response = JSON.parse(err.responseText);
            //                 $('.form-control').removeClass('is-invalid');
            //                 $('.select-image-wrapper .invalid-feedback').css('display','none');

            //                 if(response.errors){
            //                     const errors = response.errors
            //                     for (const [key, value] of Object.entries(errors)) {
            //                         if(key.startsWith("overlay_")){
            //                             const div_id = '#'+key
            //                             $('.select-image-wrapper '+ div_id).first().addClass('is-invalid');
            //                             $('.select-image-wrapper').find('.invalid-feedback').first().text(value[0]);
            //                             $('.select-image-wrapper').find('.invalid-feedback').first().css('display','block');
            //                         }else{
            //                             // console.log(`${key}: ${value}`);
            //                             $('[name="'+key+'"]').addClass('is-invalid');
            //                             $('[name="'+key+'"]').next('.invalid-feedback').text(value[0]);
            //                         }
            //                     }
            //                 }
            //             }
            //         }
            //     })
            // })
        });
    </script>
@endpush

