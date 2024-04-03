@extends('layouts.app')

@section('content')
    @include('utils.alert')
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <table class="table table-bordered user_datatable">
                    <thead>
                        <tr>
                            <th width="30px">ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th width="30px">Action</th>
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
            var table = $('.user_datatable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('users.index') }}",
                columns: [{
                        data: 'id',
                        name: 'id'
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
                        data: 'action',
                        name: 'action',

                    },
                ],
                language: {
                    infoEmpty: "No records Found",
                    emptyTable: "No records Found"
                }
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
