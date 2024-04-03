@extends('layouts.app')

@section('content')
<div class="col-4 m-auto">
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('team.update', ['team' => $team->id]) }}" enctype="multipart/form-data" class="filter-form">
                @csrf
                <div class="form-group">
                    <label>Team name</label>
                    <input type="text" value="{{ $team->name }}" class="form-control @error('name') is-invalid @enderror" name="name" placeholder="Enter team name" required />
                    @error('name')
                        <span class="error invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group row">
                    <div class="col-6 text-center m-auto">
                        <x-select-image-component name="thumbnail" url="{{ $team->thumbnail }}">
                            Thumbnail image
                        </x-select-image-component>
                    </div>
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
   
@endpush
