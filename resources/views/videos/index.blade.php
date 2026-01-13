@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Videos</div>
                <div class="card-tools">
                    <a href="{{ route('videos.create') }}" class="btn theme-color">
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
                            <th>URL</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($videos as $key => $video)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $video->display_name ?? $video->name }}</td>
                                <td>
                                    {{ $video->position }}
                                </td>
                                <td>
                                    <a href="{{ Storage::url($video->url) }}" target="_blank">{{ $video->url }}</a>
                                </td>
                                <td>
                                    <a href="{{ route('videos.edit', ['video' => $video->id]) }}" class="btn btn-sm btn-warning" data-bs-toggle="tooltip" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a>

                                    <button class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete" onclick="ConfirmForDelete('{{ route('videos.delete', ['video' => $video->id])}}')">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach

                        @if (count($videos) == 0)
                            <tr>
                                <td colspan="5" class="text-center">Data not found</td>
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
                text: "This will delete the video and all related combinations.",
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
                        data: {_token},
                        success: function(res){
                            const message = res && res.message ? res.message : "Video deleted successfully";
                            Swal.fire("Deleted!", message, "success").then(() => {
                                window.location.reload();
                            });
                        },
                        error: function(err){
                            Swal.fire("Something went wrong!", "", "error");
                        }
                    })
                }
            });
        }

        $('.datatable').DataTable();
    </script>
@endpush

