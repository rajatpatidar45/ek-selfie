@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Admins</div>
                <div class="card-tools">
                    <button class="btn theme-color" data-bs-toggle="modal" data-bs-target="#createAdmin">
                        Create admin
                    </button>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered user_datatable">
                    <thead>
                        <tr>
                            <th width="30px">ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th width="100px">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('utils.admin_modal')
@endsection

@push('page_scripts')
    <script type="text/javascript">
        $(function() {
            var table = $('.user_datatable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admins.index') }}",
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
                        data: 'email',
                        name: 'email'
                    },
                    {
                        data: 'role',
                        name: 'role'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                ]
            });
        });

        function ConfirmForDeleteUser() {
            let text = "Are you sure to delete this admin ?";
            return confirm(text);
        }
    </script>
@endpush
