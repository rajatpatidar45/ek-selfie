@extends('layouts.app')

@section('content')
<div class="col-8 m-auto">
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('videos.update', ['video' => $video->id]) }}" class="row">
                @csrf
                <div class="col-6 form-group">
                    <label>Person</label>
                    <select class="form-select @error('artist_name') is-invalid @enderror" name="artist_name" required>
                        <option value="" disabled>Select person</option>
                        @foreach ($artists as $artist)
                            @php
                                $selected = old('artist_name', $selected_artist_name) === $artist->name;
                            @endphp
                            <option value="{{ $artist->name }}" {{ $selected ? 'selected' : '' }}>
                                {{ $artist->name }}
                            </option>
                        @endforeach
                    </select>
                    <span class="error invalid-feedback">@error('artist_name') {{ $message }} @enderror</span>
                </div>

                <div class="col-6 form-group">
                    <label>Position</label>
                    <select class="form-select @error('position') is-invalid @enderror" name="position" required>
                        <option value="" disabled>Select position</option>
                        <option value="1" {{ (string) $video->position === '1' ? 'selected' : '' }}>1 - Stand left</option>
                        <option value="2" {{ (string) $video->position === '2' ? 'selected' : '' }}>2 - Stand right</option>
                        <option value="3" {{ (string) $video->position === '3' ? 'selected' : '' }}>3 - Sit left position</option>
                        <option value="4" {{ (string) $video->position === '4' ? 'selected' : '' }}>4 - Sit right position</option>
                        <option value="5" {{ (string) $video->position === '5' ? 'selected' : '' }}>5 - Hand position left</option>
                        <option value="6" {{ (string) $video->position === '6' ? 'selected' : '' }}>6 - Hand position right</option>
                    </select>
                    <span class="error invalid-feedback">@error('position') {{ $message }} @enderror</span>
                </div>

                <div class="col-12 form-group">
                    <label>URL</label>
                    <div class="input-group">
                        <input type="text" value="{{ $video->url }}" class="form-control" readonly />
                        @if (!empty($video_url))
                            <div class="input-group-text videoPreview" data-asset="{{ $video_url }}">
                                <i class="fa fa-eye"></i>
                            </div>
                        @endif
                    </div>
                    <small class="form-text text-muted">Generated automatically from person + position</small>
                </div>

                <div class="form-group text-center mt-3">
                    <button type="submit" class="btn main-btn">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        Submit
                    </button>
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
@push('page_scripts')
    <script>
        $(document).ready(function() {
            $('body').on('click','.videoPreview', function(e){
                const url = $(this).attr('data-asset');
                $('#videoPreviewModal video').attr('src', url);
                $('#videoPreviewModal').modal('show');
            })
            $("#videoPreviewModal").on('hidden.bs.modal', function (e) {
                $("#videoPreviewModal video").attr("src", "");
            });
        });
    </script>
@endpush


