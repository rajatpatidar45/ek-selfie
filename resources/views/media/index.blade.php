@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Media's</div>
                <div class="card-tools">
                    <!-- <a href="{{ route('media.create') }}" class="btn theme-color">
                        Create new media
                    </a> -->
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered media_datatable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            {{-- <th>Overlay Image</th> --}}
                            <th>Players</th>
                            <th>Camera type</th>
                            <th>Active</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                    {{-- <tbody>
                        @foreach ($medias as $key => $media)
                            <tr>
                                @php
                                    $playerNames = $media->players()->pluck('name')->toArray();
                                    $displayName = \Illuminate\Support\Str::of($media->name)
                                        ->replace('_', ' ')
                                        ->squish()
                                        ->title();
                                    $shortName = collect(preg_split('/_\\d+_?/', $media->name))
                                        ->filter()
                                        ->map(function ($segment) {
                                            return \Illuminate\Support\Str::of($segment)
                                                ->explode('_')
                                                ->first();
                                        })
                                        ->filter()
                                        ->map(function ($name) {
                                            return \Illuminate\Support\Str::of($name)->title();
                                        })
                                        ->implode('-');
                                @endphp
                                <td>{{ $key + 1 }}</td>
                                <td class="media-name-cell">
                                    <span class="media-name" title="{{ $displayName }}">
                                        {{ $shortName }}
                                    </span>
                                </td>
                                <td>
                                    {{ implode(', ', $playerNames) }}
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
                                        <i class="fa fa-eye"></i>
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
                    </tbody> --}}
                </table>
            </div>
        </div>
    </div>
@endsection

@push('page_css')
    <style>
        .media-name-cell {
            max-width: 280px;
        }

        .media-name {
            display: inline-block;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: bottom;
        }

        @media (max-width: 768px) {
            .media-name-cell {
                max-width: 180px;
            }
        }
    </style>
@endpush

@push('page_scripts')
    <script type="text/javascript">
        $(function() {
            var table = $('.media_datatable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('media.index') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'players',
                        name: 'players',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'camera_type_display',
                        name: 'camera_type'
                    },
                    {
                        data: 'active',
                        name: 'is_active',
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'id',
                        name: 'id',
                        visible: false,
                        searchable: false
                    },
                ],
                order: [[6, 'desc']],
                language: {
                    infoEmpty: "No records Found",
                    emptyTable: "No records Found"
                }
            });
        });
    </script>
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
                            if (res && res.redirect) {
                                window.location.href = res.redirect;
                                return;
                            }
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
