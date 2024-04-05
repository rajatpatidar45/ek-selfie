@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Filters</div>
                <div class="card-tools">
                    <a href="{{ route('team.create') }}" class="btn theme-color">
                        Create Team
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
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($teams as $key => $team)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $team->name }}</td>
                                <td>
                                    <img src="{{ $team->thumbnail}}" onerror="this.src='/images/placeholder-1-1.jpg'" style="height:80px" />
                                </td>

                                <td>
                                    <a href="{{ route('team.edit', ['team' => $team->id]) }}" class="btn btn-sm btn-warning" data-bs-toggle="tooltip" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </a>

                                    @if($team->players_count == 0)
                                    <button class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete" onclick="ConfirmForDeleteUser('{{ route('team.delete', ['team' => $team->id])}}')">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                        @if (count($teams) == 0)
                            <tr>
                                <td colspan="6" class="text-center">Data not found</td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4">{{ $teams->links() }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('page_scripts')
    <script>
        function ConfirmForDeleteUser(url) {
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
                            Swal.fire("Deleted!", "team has been deleted", "success");
                            window.location.reload();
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
