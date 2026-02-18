@extends('layouts.app')

@section('content')
<div class="col-12 m-auto">
        <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('media.update', ['media' => $media->id]) }}" enctype="multipart/form-data" class="row" id="media_form">
                @csrf
                <div class="col-8">
                    <div class="row">
                        <div class="col-lg-6 col-md-6 col-12 form-group">
                            <label>Media name</label>
                            @php
                                $displayName = \Illuminate\Support\Str::of($media->name)
                                    ->replace('_', ' ')
                                    ->squish()
                                    ->title();
                                $shortName = collect(preg_split('/_\\d+_?/', $media->name))
                                    ->filter()
                                    ->map(function ($segment) {
                                        return \Illuminate\Support\Str::of($segment)
                                            ->explode('_')
                                            ->first();
                                    })
                                    ->filter()
                                    ->map(function ($name) {
                                        return \Illuminate\Support\Str::of($name)->title();
                                    })
                                    ->implode('-');
                            @endphp
                            <input type="text" value="{{ $shortName }}" title="{{ $displayName }}" class="form-control @error('name') is-invalid @enderror" name="name" placeholder="Enter name" required readonly />
                            <span class="error invalid-feedback">@error('name') {{ $message }} @enderror</span>
                        </div>

                        <div class="col-lg-6 col-md-6 col-12 form-group">
                            <label>Capture from second</label>
                            <input type="number" value="{{ $media->capture_second }}" class="form-control @error('capture_second') is-invalid @enderror" name="capture_second" placeholder="Enter seconds" readonly />
                            @error('capture_second')<span class="error invalid-feedback"> {{ $message }} @enderror</span>
                        </div>

                        <div class="col-lg-6 col-md-6 col-12 form-group">
                            <label>Camera type</label>
                            <select class="form-select @error('camera_type') is-invalid @enderror" name="camera_type" required disabled>
                                <option value="" disabled>Select camera type</option>
                                <option value="portrait" {{ $media->camera_type == 'portrait' ? 'selected' : '' }}>Portrait</option>
                                <option value="selfie" {{ $media->camera_type == 'selfie' ? 'selected' : '' }}>Selfie</option>
                            </select>
                            <span class="error invalid-feedback">@error('camera_type') {{ $message }} @enderror</span>
                        </div>

                        <!-- <div class="col-lg-6 col-md-6 col-12 form-group d-flex align-items-center justify-content-center pt-4">
                            <x-checkbox-component name="is_active" checked="{{ $media->is_active }}">
                                Active
                            </x-checkbox-component>
                        </div> -->

                        <div class="col-lg-6 col-md-6 col-12 form-group hand-type-col {{ $media->camera_type == 'selfie' ? '' : 'd-none' }}">
                            <label>Hand type</label>
                            <select class="form-select @error('hand_type') is-invalid @enderror" name="hand_type" disabled>
                                <option value="">Select hand type</option>
                                <option value="left" {{ $media->hand_type == 'left' ? 'selected' : '' }}>Left hand</option>
                                <option value="right" {{ $media->hand_type == 'right' ? 'selected' : '' }}>Right hand</option>
                            </select>
                            @error('hand_type') <span class="error invalid-feedback">{{ $message }} @enderror</span>
                        </div>
                    </div>
                </div>

                <a data-fancybox='gallery' href="{{ $media->overlay_image }}" class="col-4 text-center text-black text-decoration-none">
                    <x-select-image-component name="overlay_image" url="{{ $media->overlay_image }}">
                        <span>Overlay image</span>
                    </x-select-image-component>
                </a>

                {{-- <div class="col-lg-6 col-md-6 col-12 form-group">
                    <label>Team</label>
                    <select class="form-select @error('team_id') is-invalid @enderror" name="team_id">
                        <option value="">Select Team</option>
                        @foreach ($teams as $team)
                            <option value="{{ $team->id }}" {{ $media->team_id == $team->id ? 'selected' : '' }}>{{ $team->name }}</option>
                        @endforeach
                    </select>
                    @error('team_id')
                        <span class="error invalid-feedback">{{ $message }}</span>
                    @enderror
                </div> --}}

                <div class="col-12 form-group">
                    <label>Select Players</label>
                    @php $selectedPlayers = $media->players()->pluck('artists.id')->toArray(); @endphp
                    <select class="select2 select2-preload form-select @error('players') is-invalid @enderror" name="players[]" multiple="multiple" required disabled>
                        @foreach ($artists as $artist)
                            <option value="{{ $artist->id }}" {{ in_array($artist->id, $selectedPlayers) ? 'selected' : '' }}>{{ $artist->name }}</option>
                        @endforeach
                    </select>
                    <span class="error invalid-feedback">@error('players') {{ $message }} @enderror</span>
                </div>

                <div class="col-2 form-group mt-4 mb-0">
                    <label> Video  language</label>
                </div>
                <div class="col-5 form-group mt-4 mb-0">
                    <label> Webm Video for Android</label>
                </div>
                <div class="col-5 form-group mt-4 mb-0">
                    <label> Mp4 Video for IOS</label>
                </div>

                @php
                    $languages = ['en'];
                @endphp              

                @foreach ($languages as $lang)
                    <div class="row mb-3">
                        <div class="col-2 text-center form-group">
                            <input type="text" name="asset_locale[]" class="form-control" value="{{ $lang  }}" readonly />
                        </div>
                        <div class="col-5 asset_media" id="asset_{{$lang}}_webm">
                            <div class="form-group input-group mb-0">
                                <input type="text" class="video-input form-control @error('asset.{{$lang}}.webm') is-invalid @enderror"
                                    value="{{ $media_assets[$lang]['asset_webm'] ?? '' }}"
                                    name="assets_webm[{{ $lang }}]"
                                    placeholder="Webm Video for Android"
                                    readonly
                                />
                                @if(!empty($media_assets[$lang]) && !empty($media_assets[$lang]['asset_webm']))
                                    @php 
                                        $transformation = $media->camera_type == 'selfie' ? 'w_750,h_500' :'w_500,h_750';
                                    @endphp 
                                    <!-- <div class="input-group-text videoPreview" data-asset="{{ str_replace('/video/upload/','/video/upload/q_auto:good/'.$transformation.'/',$media_assets[$lang]['asset_webm']) }}"> -->
                                        <div class="input-group-text videoPreview" data-asset="{{ url(Storage::url($media_assets[$lang]['asset_webm'])) }}">
                                        <i class="fa fa-eye"></i>
                                    </div>
                                @endif
                                <div class="input-group-text upload-widget" data-video-type="webm">
                                    Upload
                                </div>
                                <span class="error invalid-feedback">@error('asset.{{$lang}}.webm') {{ $message }} @enderror</span>
                            </div>
                            @if(!empty($media_assets[$lang]) && !empty($media_assets[$lang]['asset_webm']))
                                @php 
                                    $path = $media_assets[$lang]['asset_webm'];
                                    $fileName = basename($path);
                                @endphp
                                <small class=""><b>Name :</b> {{ $fileName }}</small>
                            @endif
                        </div>                        

                        <div class="col-5  asset_media_ios" id="asset_{{$lang}}_mp4">
                            <div class="form-group input-group mb-0">
                                <input type="text" class="video-input form-control @error('asset.{{$lang}}.mp4') is-invalid @enderror" 
                                    value="{{ $media_assets[$lang]['asset_mp4'] ?? ''}}"
                                    name="assets_mp4[{{ $lang }}]"
                                    placeholder="Mp4 Video for IOS" 
                                    readonly
                                />
                                @if(!empty($media_assets[$lang]) && !empty($media_assets[$lang]['asset_mp4']))
                                    <!-- <div class="input-group-text videoPreview" data-asset="{{ $media_assets[$lang]['asset_mp4'] }}"> -->
                                    <div class="input-group-text videoPreview" data-asset="{{ url(Storage::url($media_assets[$lang]['asset_mp4'])) }}">
                                        <i class="fa fa-eye"></i>
                                    </div>
                                @endif
                                <div class="input-group-text upload-widget" data-video-type="mp4">
                                    Upload
                                </div>
                                <span class="error invalid-feedback">@error('asset.{{$lang}}.mp4') {{ $message }} @enderror</span>
                            </div>
                            @if(!empty($media_assets[$lang]) && !empty($media_assets[$lang]['asset_mp4']))
                                @php 
                                    $path = $media_assets[$lang]['asset_mp4'];
                                    $fileName = basename($path);
                                @endphp
                                <small class=""><b>Name :</b> {{ $fileName }}</small>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="form-group text-center mt-3">
                    <a href="{{ url()->previous() }}" class="btn btn-outline-secondary back-btn">
                        Back
                    </a>
                </div>
            </form>
        </div>
        <div class="modal fade" id="videoPreviewModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-lg">
              <div class="modal-content">
                <div class="modal-body preview-video-wapper">
                  <video class="video-preview-ifrem" autoplay controls muted src=''>
                  </video>
                </div>
              </div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('page_css')
    <style>
        #media_form .select2-preload {
            visibility: hidden;
        }

        #media_form .select2-preload + .select2-container {
            visibility: hidden;
        }

        body.select2-ready #media_form .select2-preload + .select2-container {
            visibility: visible;
        }
        #media_form .upload-widget,
        #media_form .edit-thumbnail-wrapper {
            display: none;
        }

        #media_form .form-control[readonly] {
            background-color: #f8f9fa;
            color: #212529;
            opacity: 1;
        }

        #media_form .form-select[disabled] {
            background-color: #f8f9fa;
            color: #212529;
            opacity: 1;
        }

        #media_form .select2-container--default.select2-container--disabled .select2-selection--multiple {
            background-color: #f8f9fa;
            color: #212529;
        }

        #media_form .select2-container {
            pointer-events: none;
        }

        #media_form .select2-selection__choice__remove {
            display: none;
        }

        #media_form .custom-control-input,
        #media_form .custom-control-label {
            pointer-events: none;
        }
    </style>
@endpush
@push('page_scripts')
    <script>
        $(document).ready(function() {
            $(function() {
                $('.select2').select2();
            });
            $('body').addClass('select2-ready');

            
            let val = $('.select-language').val();
            $('#asset_'+val+'_mp4').removeClass('d-none');
            $('#asset_'+val+'_webm').removeClass('d-none');

            $('body').on('change','.select-language', function(e){
                let lang = e.target.value;
                $('.asset_media').addClass('d-none');
                $('.asset_media_ios').addClass('d-none');

                $('#asset_'+lang+'_mp4').removeClass('d-none');
                $('#asset_'+lang+'_webm').removeClass('d-none');
            });

            $('body').on('click','.videoPreview', function(e){
                const url = $(this).attr('data-asset');
                $('#videoPreviewModal video').attr('src', url);
                $('#videoPreviewModal').modal('show');
            })
            $("#videoPreviewModal").on('hidden.bs.modal', function (e) {
                $("#videoPreviewModal video").attr("src", "");
            });    

            $('body').on('change','select[name="camera_type"]', function(e){
                const val = $(this).val();
                if(val === 'portrait'){
                    $('.hand-type-col').addClass('d-none');
                }else if(val === 'selfie'){
                    $('.hand-type-col').removeClass('d-none');
                }
            })

            $('body').on('submit', '#media_form', function(e){
                e.preventDefault();
                
                const action = $(this).attr('action');
                var formData = new FormData(this);
                const submitButton = $(this).find('button[type="submit"]')
                submitButton.attr('disabled', 'disabled');
                $.ajax({
                    beforeSend: function (xhr){
                        xhr.setRequestHeader("Accept","application/json");
                    }, 
                    // headers: {
                    //     "Accept": "application/json"
                    // },
                    type: 'post',
                    url : action,
                    data: formData,
                    contentType: false, // NEEDED, DON'T OMIT THIS (requires jQuery 1.6+)
                    processData: false,
                    success: function(res){
                        window.location.href = res.redirect
                    },
                    error: function(err){
                        submitButton.removeAttr('disabled');
                        if(err.status === 422){
                           
                            const response = JSON.parse(err.responseText);
                            $('.form-control').removeClass('is-invalid');
                            $('.select-image-wrapper .invalid-feedback').css('display','none');

                            if(response.errors){
                                const errors = response.errors
                                for (const [key, value] of Object.entries(errors)) {
                                    if(key.startsWith("overlay_")){
                                        const div_id = '#'+key
                                        $('.select-image-wrapper '+ div_id).first().addClass('is-invalid');
                                        $('.select-image-wrapper').find('.invalid-feedback').first().text(value[0]);
                                        $('.select-image-wrapper').find('.invalid-feedback').first().css('display','block');
                                    }else{
                                        
                                        $('[name="'+key+'"]').addClass('is-invalid');
                                        $('[name="'+key+'"]').next('.invalid-feedback').text(value[0]);
                                    }
                                }
                            }
                        }
                    }
                })
            })
        });
    </script>
@endpush

