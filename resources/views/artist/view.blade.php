@extends('layouts.app')

@section('content')
<div class="col-12">
    <div class="card">
        <div class="card-body">
           
            <div class="row">
                <div class="col-md-3">
                    <div class="card card-primary">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12">
                                    <div class="artist_logo">
                                        <a data-fancybox="gallery" href="{{ $artist->thumbnail }}">
                                            <img src="{{ $artist->thumbnail }}" class="img-fluid mb-2" alt="white sample" />
                                        </a>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <!-- Default switch -->
                                    <div class="d-flex align-items-center gap-20">
                                        <p class="mb-0">{{ $artist->is_active == 1 ? 'Active' : 'Deactive' }}</p>
                                        <div class="custom-control custom-switch">

                                        </div>
                                    </div>
                                    <form>
                                        <div class="form-group mt-3">
                                            <div class="input-group input-group-lg input_search">
                                                <h4>{{ $artist->name }}</h4>

                                            </div>
                                        </div>
                                    </form>
                                </div>

                            </div>
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                    <div class="row justify-content-center">
                        <div class="col-md-6"> <a href="{{ route('artist.edit', [$artist->id]) }}" class="text-light"><button
                                    class="main-btn">Edit
                                    artist</button></a></div>
                    </div>
                </div>
                <div class="col-md-12 mt-4">
                    <div class="card card-secondary">
                        <div class="card-body">
                            <p>Edit template</p>
                            <div class="row">
                                @foreach ($images as $image)
                                    <div class="col-sm-2">
                                        <div class="user_details_gallery">
                                            <a data-fancybox="gallery" href="{{ '/storage/' . $image->fullimage }}">
                                                <img src="{{ '/storage/' . $image->thumbnail }}" class="img-fluid mb-2"
                                                    alt="white sample" />
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                    <!-- /.card -->
                </div>
            </div>
            <!-- /.content -->
        </div>
    </div>
</div>
@endsection
