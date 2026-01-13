@extends('layouts.app')

@section('content')
<div class="col-8 m-auto">
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('videos.store') }}" class="row" enctype="multipart/form-data">
                @csrf
                <div class="col-6 form-group">
                    <label>Person</label>
                    <select class="form-select @error('artist_id') is-invalid @enderror" name="artist_id" required>
                        <option value="" disabled {{ old('artist_id') === null ? 'selected' : '' }}>Select person</option>
                        @foreach ($artists as $artist)
                            <option value="{{ $artist->id }}" {{ (string) old('artist_id') === (string) $artist->id ? 'selected' : '' }}>
                                {{ $artist->name }}
                            </option>
                        @endforeach
                    </select>
                    <span class="error invalid-feedback">@error('artist_id') {{ $message }} @enderror</span>
                </div>
                <div class="col-6 form-group">
                    <label>Position</label>
                    <select class="form-select @error('position') is-invalid @enderror" name="position" required>
                        <option value="" disabled {{ old('position') === null ? 'selected' : '' }}>Select position</option>
                        <option value="1" {{ (string) old('position') === '1' ? 'selected' : '' }}>1 - Stand left</option>
                        <option value="2" {{ (string) old('position') === '2' ? 'selected' : '' }}>2 - Stand right</option>
                        <option value="3" {{ (string) old('position') === '3' ? 'selected' : '' }}>3 - Sit left position</option>
                        <option value="4" {{ (string) old('position') === '4' ? 'selected' : '' }}>4 - Sit right position</option>
                        <option value="5" {{ (string) old('position') === '5' ? 'selected' : '' }}>5 - Hand position left</option>
                        <option value="6" {{ (string) old('position') === '6' ? 'selected' : '' }}>6 - Hand position right</option>
                    </select>
                    <span class="error invalid-feedback">@error('position') {{ $message }} @enderror</span>
                </div>
                <div class="col-12 form-group mt-2">
                    <label>Video (MOV only)</label>
                    <input type="file" name="video" class="form-control @error('video') is-invalid @enderror" accept="video/quicktime,.mov" required>
                    <small class="form-text text-muted">Max size: 500 MB</small>
                    <span class="error invalid-feedback">@error('video') {{ $message }} @enderror</span>
                </div>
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


