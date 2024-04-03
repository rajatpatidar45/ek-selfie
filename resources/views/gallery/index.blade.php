@extends('layouts.app')

@section('content')
    
    <div class="col-12">
        @include('utils.alert')
        <div class="card">
            <div class="card-header">
                <div class="card-title">Gallery</div>
            </div>
            <div class="card-body">
                <form action="{{ route('gallery') }}" method="get" id="filter-form">
                    <div class="row mt-2 mb-4 d-flex align-items-center">
                        <div class="col-3">
                            <label>Select User:</label>
                            <select class="select2 form-control mt-1" style="width: 100%;" id="dropdown"
                                name="{{ \App\Utils\Constants::SEARCH_USER_ID }}">
                            </select>
                        </div>
                        <div class="col-3">
                            <label>Start Date:</label>
                            <input type="date" name="{{ \App\Utils\Constants::START_DATE }}" class="form-control start_date"
                                placeholder="Select start date" value="{{ request()->start_date }}">
                        </div>
                        <div class="col-3">
                            <label>End Date:</label>
                            <input type="date" name="{{ \App\Utils\Constants::END_DATE }}" class="form-control end_date"
                                placeholder="Select end date" value="{{ request()->end_date }}">
                        </div>
                        <div class="col-3">
                            <label class="control-label d-block">Filter:</label>
                            <button type="submit" class="btn theme-color" style=" color:white">Filter</button>
                            <button type="submit" class="prepare-zip theme-color btn" style=" color:white">Prepare
                                Zip</button>
                        </div>
                        <div class="">
                        </div>
                    </div>
                </form>
                <hr />

                <div class="row">
                    <div class="col-12">
                        @if (count($images) > 0)
                            <div class="row image_gallery">
                                @foreach ($images as $image)
                                    <div class="col-sm-2">
                                        <a data-fancybox="gallery" href="{{ $image->source_url }}">
                                            <img src="{{ $image->source_url }}" class="img-fluid mb-2 position"
                                                alt="white sample" />
                                        </a>
                                        <form action="{{ route('image.delete', [$image->id]) }}" method="get"
                                            class="form-delete">
                                            <button onclick="return confirm('Are you sure you want to delete')"
                                                class="fa fa-close btn close" style="font-size:18px">
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <h5>No images found</h5>
                        @endif
                        <div>
                            <nav aria-label="Page navigation example">
                                <ul class="pagination">
                                    {!! $images->links('pagination::bootstrap-4') !!}
                                </ul>
                            </nav>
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

            $(function() {
                $('.select2').select2();
            });

            $('.prepare-zip').click(function() {
                var startDate = $('.start_date').val();
                var endDate = $('.end_date').val();
                var userId = $('#dropdown').val();
                var zipMake = true;
                // Create a hidden input field for each additional parameter
                $('#filter-form').append('<input type="hidden" name="zip_make" value="' +
                    zipMake + '">');

                // Submit the form
            });
        });
    </script>
@endpush
