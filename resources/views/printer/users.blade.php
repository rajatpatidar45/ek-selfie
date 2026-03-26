@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex flex-column gap-2">
                        <div class="card-title">Printer Users</div>
                        <ul class="nav nav-tabs printer-tabs">
                            <li class="nav-item">
                                <a href="{{ route('printer.index') }}" class="nav-link">Printer Stats</a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('printer.users.index') }}" class="nav-link active">Printer Users</a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('printer.alerts.index') }}" class="nav-link">Printer Email Recipients</a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-tools">
                        <button class="btn theme-color" data-bs-toggle="modal" data-bs-target="#createPrinterUser">
                            Create printer user
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered printer_user_datatable">
                    <thead>
                        <tr>
                            <th width="30px">ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th width="100px">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('utils.printer_user_modal')
@endsection

@push('page_scripts')
    <script type="text/javascript">
        $(function() {
            const printerUsersTable = $('.printer_user_datatable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('printer.users.index') }}",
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
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                ],
                language: {
                    infoEmpty: "No records Found",
                    emptyTable: "No records Found"
                }
            });

            window.ConfirmForDeletePrinterUser = function(url) {
                Swal.fire({
                    title: "Are you sure?",
                    text: "You won't be able to revert this!",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#3085d6",
                    cancelButtonColor: "#d33",
                    confirmButtonText: "Yes, delete it!"
                }).then((result) => {
                    if (!result.isConfirmed) {
                        return;
                    }

                    $.ajax({
                        url: url,
                        type: "POST",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function() {
                            printerUsersTable.ajax.reload(null, false);
                        },
                        error: function(xhr) {
                            const message = xhr.responseJSON && xhr.responseJSON.message ?
                                xhr.responseJSON.message :
                                "Something went wrong!";
                            Swal.fire(message, "", "error");
                        }
                    });
                });
            };
        });
    </script>
@endpush
