@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Filters</div>
                <div class="card-tools">
                    <a href="{{ route('filter.create') }}" class="btn theme-color">
                        Create Filter
                    </a>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Thumbnail</th>
                            <th>Background thumbnail</th>
                            <th>Active</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($filters as $key => $filter)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $filter->name }}</td>
                                <td>
                                    <img src="{{ $filter->thumbnail}}" onerror="this.src='/images/placeholder-1-1.jpg'" style="height:80px" />
                                </td>
                                <td>
                                    <img src="{{ $filter->background_thumbnail}}" onerror="this.src='/images/placeholder-1-1.jpg'" style="height:80px" />
                                </td>
                                <td>
                                    @if ($filter->active)
                                        <span class="badge badge-success">Yes</span>
                                    @else
                                        <span class="badge badge-danger">No</span>
                                    @endif
                                </td>

                                <td>
                                    <a href="{{ route('filter.edit', ['filter' => $filter->id]) }}" class="btn btn-sm btn-warning" data-bs-toggle="tooltip" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a>

                                    <button class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete" onclick="ConfirmForDeleteFilter('{{ route('filter.delete', ['filter' => $filter->id]) }}')">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach

                        @if (count($filters) == 0)
                            <tr>
                                <td colspan="6" class="text-center">Data not found</td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6">{{ $filters->links() }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('page_scripts')
    <script>
        function ConfirmForDeleteFilter(url) {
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
                            Swal.fire("Deleted!", "Filter has been deleted", "success");
                            setTimeout(() => {
                                window.location.reload();
                            }, 2000);
                        },
                        error: function(err){
                            Swal.fire("Something went wrong!", "", "error");
                        }
                    })
                }
            });
        }
    </script>
@endpush
