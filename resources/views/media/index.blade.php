@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Media's</div>
                <div class="card-tools">
                    <a href="{{ route('media.create') }}" class="btn theme-color">
                        Create new media
                    </a>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered datatable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Overlay Image</th>
                            <th>Players</th>
                            <th>Camera type</th>
                            <th>Active</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($medias as $key => $media)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $media->name }}</td>
                                <td>
                                    <a data-fancybox='gallery' href="{{ $media->overlay_image }}">
                                        <img width='50' src="{{ $media->overlay_image }}" onError="this.src='/images/user_placeholder.png'" />
                                    </a>
                                </td>
                                <td>
                                    {{ implode(', ', $media->players()->pluck('name')->toArray()) }}
                                </td>
                                <td>{{ $media->camera_type}} {{ $media->camera_type == 'selfie' ? ': '.$media->hand_type : '' }}</td>
                                <td>
                                    @if ($media->is_active)
                                        <span class="badge badge-success">Yes</span>
                                    @else
                                        <span class="badge badge-danger">No</span>
                                    @endif
                                </td>

                                <td>
                                    <a href="{{ route('media.edit', ['media' => $media->id]) }}" class="btn btn-sm btn-warning" data-bs-toggle="tooltip" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a>

                                    <button class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete" onclick="ConfirmForDelete('{{ route('media.delete', ['media' => $media->id])}}')">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach

                        @if (count($medias) == 0)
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
                        data: {_token},
                        success: function(res){
                            window.location.reload();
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
