<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ config('app.name') }}</title>
    <meta content='width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no' name='viewport'>
    @include('layouts.favicon')

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.14.0/css/all.min.css" />

    @stack('third_party_stylesheets')

    @stack('page_css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" >
    <link href="https://cdn.datatables.net/1.10.16/css/jquery.dataTables.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/2.5.3/css/bootstrap-colorpicker.min.css"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" />
    <link rel="stylesheet" href="{{asset('backend/assets/css/daterangepicker.css')}}">
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('backend/assets/css/style.css?v=20052024.16.10') }}" />

    <!-- Google tag (gtag.js) -->
    {{-- <script async src="https://www.googletagmanager.com/gtag/js?id=G-ETWBVWQVNS"></script> --}}
    <script src="{{ asset('front/assets/js/googletagmanager.js') }}"></script>
    <script>  window.dataLayer = window.dataLayer || [];   function gtag(){dataLayer.push(arguments);}   gtag('js', new Date());   gtag('config', 'G-ETWBVWQVNS'); </script>
</head>

<body class="hold-transition sidebar-mini layout-fixed layout-footer-fixed">
    <div class="wrapper">
        <!-- Main Header -->
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <!-- Left navbar links -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button">
                        <i class="fas fa-bars"></i>
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a href="#" class="btn btn-default btn-flat float-right"
                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <i class="fas fa-power-off"></i> Sign out
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </li>

                <li class="nav-item dropdown user-menu">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                        <img src="/images/user_placeholder.png" class="user-image img-circle elevation-2" alt="User Image">
                        <span class="d-none d-md-inline">{{ Auth::user()->name }}</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Left side column. contains the logo and sidebar -->
        @include('layouts.sidebar')

        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <div class="content-header">
                @include('utils.alert')
            </div>
            <div class="content">
                @yield('content')
            </div>
        </div>

        <!-- Main Footer -->
        <footer class="main-footer">
            <div class="float-right d-none d-sm-block">
                <b>Version</b> 2.0.0
            </div>
        </footer>
    </div>

    <script src="https://upload-widget.cloudinary.com/latest/global/all.js" type="text/javascript"></script> 
    {{-- <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.js"></script> --}}
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.0/jquery.validate.js"></script>
    <script src="https://cdn.datatables.net/1.10.16/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{asset('backend/assets/js/moment.min.js')}}"></script> {{-- also using in date-range picker --}}
    <script src="{{asset('backend/assets/js/daterangepicker.js')}}"></script> {{-- also using in date-range picker --}}

    {{-- @vite(['resources/js/app.js']) --}}
    @stack('third_party_scripts')
    @stack('page_scripts')

    <script>
        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
        const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))
    </script>
    
    @include('js.script')

    {{-- preview image --}}
    <script>
        function previewImage(inputId, imgId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(imgId);
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            if (file) {
                reader.readAsDataURL(file);
            } else {
                preview.src = "";
                preview.style.display = 'none';
            }
        }
    </script> <!-- Daterangepicker JS -->
    <script>
        $(document).ready(function() {

            let selected = $('#reportrange').val(); // get value from query string
            let hasSelectedRange = selected && selected.includes('to');
            let start = moment().startOf('day');
            let end = moment().endOf('day');
            let allRangeKey = 'All';

            function updateAllState(picker) {
                picker.container.find('.ranges li').removeClass('active');
                let allOption = picker.container.find('.ranges li[data-range-key="' + allRangeKey + '"]');
                if (allOption.length) {
                    allOption.addClass('active');
                }
                picker.container.find('td.active, td.start-date, td.end-date, td.in-range').removeClass('active start-date end-date in-range');
                picker.container.find('.drp-selected').text('');
                picker.container.find('.applyBtn').prop('disabled', true);
            }

            // If user selected a previous range, parse it
            if (hasSelectedRange) {
                let parts = selected.split('to');
                start = moment(parts[0]);
                end = moment(parts[1]);
                // Show selected text on the button
                $('#daterange-btn span').html(start.format('YYYY-MM-DD') + ' to ' + end.format('YYYY-MM-DD'));
            } else {
                $('#daterange-btn span').html(allRangeKey);
            }

                $('#daterange-btn').daterangepicker({
                    startDate: start, // <-- required
                    endDate: end, // <-- required
                    ranges: {
                        'Today': [moment(), moment()],
                        'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                        'This Month': [moment().startOf('month'), moment().endOf('month')],
                        'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1,
                            'month').endOf('month')]
                    },
                    // startDate: moment().subtract(7, 'days'),
                    // endDate: moment()
                });

            let pickerInstance = $('#daterange-btn').data('daterangepicker');
            if (pickerInstance && !pickerInstance.container.find('.ranges li[data-range-key="' + allRangeKey + '"]').length) {
                pickerInstance.container.find('.ranges ul').append('<li data-range-key="' + allRangeKey + '">' + allRangeKey + '</li>');
            }

            $('#daterange-btn').on('apply.daterangepicker', function(ev, picker) {
                    let start = picker.startDate;
                    let end = picker.endDate;

                    $('#reportrange').val(
                        start.format('YYYY-MM-DD') + 'to' + end.format('YYYY-MM-DD')
                    );

                    $('#daterange-btn span').html(
                        start.format('YYYY-MM-DD') + ' to ' + end.format('YYYY-MM-DD')
                    );

                    $('#reportrange').trigger('change');
                }
            );

            $(document).on('click.daterangepicker-all', '.daterangepicker .ranges li[data-range-key="' + allRangeKey + '"]', function() {
                $('#reportrange').val('');
                $('#daterange-btn span').html(allRangeKey);
                $('#analytics-loader').show();
                $('#mainForm').submit();
            });

            $('#daterange-btn').on('show.daterangepicker', function(ev, picker) {
                if (!picker.container.find('.ranges li[data-range-key="' + allRangeKey + '"]').length) {
                    picker.container.find('.ranges ul').append('<li data-range-key="' + allRangeKey + '">' + allRangeKey + '</li>');
                }

                if (!$('#reportrange').val()) {
                    updateAllState(picker);
                }
            });
        });
    </script>

</body>

</html>
