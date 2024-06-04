@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Persons</div>
                <div class="card-tools">
                    <a href="{{ route('artist.create') }}" class="btn theme-color">
                        Create Person
                    </a>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered artist_datatable">
                    <thead>
                        <tr>
                            <th width="30px">ID</th>
                            <th>Thumbnail</th>
                            <th>Background Thumbnail</th>
                            <th>Tshirt Thumbnail</th>
                            <th>Name</th>
                            <th>Team</th>  
                            <th>Active</th>  
                            <th width="100px">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('page_scripts')
    <script type="text/javascript">
        $(function() {
            var table = $('.artist_datatable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('artists.index') }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'thumbnail',
                        name: 'thumbnail'
                    },
                    {
                        data: 'background_thumbnail',
                        name: 'Background thumbnail'
                    },
                    {
                        data: 'tshirt_thumbnail',
                        name: 'tshirt thumbnail'
                    },
                    {
                        data: 'name',
                        name: 'name'
                    },                    
                    {
                        data: 'team',
                        name: 'Team'
                    },
                    {
                        data: 'is_active',
                        name: 'active'
                    },
                    {
                        data: 'action',
                        name: 'action',

                    },
                ]
            });
        });
    </script>
    <script>
        function ConfirmForDeleteUser() {
            let text = "Are you sure to delete this user ?";
            return confirm(text);
        }
    </script>
@endpush
