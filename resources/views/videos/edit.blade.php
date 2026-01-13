@extends('layouts.app')

@section('content')
<div class="col-8 m-auto">
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('videos.update', ['video' => $video->id]) }}" class="row" enctype="multipart/form-data">
                @csrf
                <div class="col-6 form-group">
                    <label>Person</label>
                    <input type="text" class="form-control" value="{{ $video->display_name ?? $video->name }}" readonly>
                </div>

                <div class="col-6 form-group">
                    <label>Position</label>
                    <input type="text" class="form-control" value="{{ $video->position }}" readonly>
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

                <div class="col-12 form-group mt-2">
                    <label>Replace Video (MOV only)</label>
                    <input type="file" name="video" class="form-control @error('video') is-invalid @enderror" accept="video/quicktime,.mov">
                    <small class="form-text text-muted">Max size: 500 MB</small>
                    <span class="error invalid-feedback">@error('video') {{ $message }} @enderror</span>
                </div>
                <div class="col-12 mt-2">
                    <small class="form-text text-muted">
                        Note: Updating this video will delete all related combinations.
                    </small>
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


