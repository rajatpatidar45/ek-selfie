@extends('layouts.app')

@section('content')
<div class="col-6 m-auto">
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('filter.update', ['filter' => $filter->id]) }}" enctype="multipart/form-data" class="filter-form">
                @csrf
                <div class="form-group">
                    <label>Filter name</label>
                    <input type="text" value="{{ $filter->name }}" class="form-control @error('name') is-invalid @enderror" name="name" placeholder="Filter name" required />
                    @error('name')
                        <span class="error invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group row">
                    <div class="col-6 text-center">
                        <x-select-image-component name="thumbnail" url="{{ $filter->thumbnail }}">
                            Thumbnail image
                        </x-select-image-component>
                    </div>
                    <div class="col-6 text-center">
                        <x-select-image-component name="background_thumbnail" url="{{ $filter->background_thumbnail }}">
                            Background Thumbnail image
                        </x-select-image-component>
                    </div>
                </div>

                <div class="form-group">                  
                    <label>DeepAR File</label>
                    <input type="file" class="form-control @error('deepar_file') is-invalid @enderror" name="deepar_file" accept=".deepar" />
                    @error('deepar_file')
                        <span class="error invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <x-checkbox-component name="active" checked="{{ $filter->active }}">
                    Active
                </x-checkbox-component>

                <div class="form-group text-center">
                    <button type="submit" class="btn main-btn">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection