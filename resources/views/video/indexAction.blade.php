@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Media's</div>
                <div class="card-tools">
                    <a href="" class="btn theme-color">
                        Create new video
                    </a>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered datatable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Url</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($videos as $key => $video)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $video->name }}</td>
                                <td>{{ $video->position }}</td>
                                <td>{{ $video->url }}</td>
                            </tr>
                        @endforeach

                        @if (count($videos) == 0)
                            <tr>
                                <td colspan="6" class="text-center">Data not found</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('page_scripts')
    <script>
        function ConfirmForDelete(url) {
            Swal.fire({
                title: "Are you sure?",
                text: "You won't be able to revert this!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, delete it!"
            }).then((result) => {
                if (result.isConfirmed) {
                    const _token = "{{ csrf_token() }}";
                    $.ajax({
                        url: url,
                        type: "POST",
                        data: {
                            _token
                        },
                        success: function(res) {
                            window.location.reload();
                        },
                        error: function(err) {
                            Swal.fire("Something went wrong!", "", "error");
                        }
                    })
                }
            });
        }

        $('.datatable').DataTable();
    </script>
@endpush
