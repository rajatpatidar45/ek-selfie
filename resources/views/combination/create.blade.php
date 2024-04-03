@extends('layouts.app')

@section('content')
<div class="col-8 m-auto">
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('combination.store') }}" enctype="multipart/form-data" class="row">
                @csrf
                <div class="col-lg-6 col-md-6 col-12 form-group">
                    <label>Combination name</label>
                    <input type="text" value="{{ old('combination_name') }}" class="form-control @error('combination_name') is-invalid @enderror" name="combination_name" placeholder="Enter combination name" required />
                    @error('combination_name')
                        <span class="error invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-lg-6 col-md-6 col-12 form-group">
                    <label>Capture from second</label>
                    <input type="number" value="{{ old('capture_second') }}" class="form-control @error('capture_second') is-invalid @enderror" name="capture_second" placeholder="Enter seconds" />
                    @error('capture_second')
                        <span class="error invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-lg-6 col-md-6 col-12 form-group">
                    <label>Hand type</label>
                    <select class="form-select @error('hand_type') is-invalid @enderror" name="hand_type">
                        <option value="">Select hand type</option>
                        <option value="left">Left hand</option>
                        <option value="right">Right hand</option>
                    </select>
                    @error('hand_type')
                        <span class="error invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-lg-6 col-md-6 col-12 form-group">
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
                </div>

                <div class="col-12 form-group">
                    <label>Select Players</label>
                    <select class="select2 form-select @error('players') is-invalid @enderror" name="players[]" multiple="multiple">
                        @foreach ($artists as $artist)
                            <option value="{{ $artist->id }}">{{ $artist->name }}</option>
                        @endforeach
                    </select>
                    @error('players')
                        <span class="error invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-12 text-center m-auto form-group">
                    <x-select-image-component name="asset" accept="image/*, video/*">
                        Video
                    </x-select-image-component>
                </div>

                <div class="form-group text-center">
                    <button type="submit" class="btn main-btn">Submit</button>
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
        });
    </script>
@endpush

