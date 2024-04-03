@extends('layouts.app')
@push('page_css')
    <style>
        a.disable {
            pointer-events: none;
            color: #6d6464;

        }
    </style>
@endpush

@section('content')
    <div class="col-12">
        <div class="card">
            @include('utils.alert')
            <div class="col-12 table-responsive">
                <table class="table table-bordered zip_datatable">
                    <thead>
                        <tr>
                            <th width="30px">ID</th>
                            <th>Url</th>
                            <th>Zip Status</th>
                            <th>Zip Date</th>
                            <th>User Name</th>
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
            var table = $('.zip_datatable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('zip') }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'Url',
                        name: 'Url'
                    },
                    {
                        data: 'Download',
                        name: 'Download'
                    },
                    {
                        data: 'Date',
                        name: 'Date'
                    },
                    {
                        data: 'User',
                        name: 'User'
                    },
                    {
                        data: 'Action',
                        name: 'Action',
                        orderable: false,
                        searchable: false
                    },
                ]
            });
        });
        $(document).ready(function() {
            $('.disable').parent().parent().css('background-color', '#ecebeb !important');
        })
    </script>
@endpush
