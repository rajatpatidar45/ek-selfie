@extends('layouts.app')
@push('page_css')
<style>
  /* Basic Reset and Root Variables */
:root {
    --white: #ffffff;
    --light-gray: #f2f2f2;
    --medium-gray: #e0e0e0;
    --dark-gray: #444444;
    --main-border: #bbbbbb;
    --active-blue: #007bff;
    --header-bg: #5a5a5a; /* For bottom table header */
    --wrapper-bg: #f5f5f5; /* Light gray background for bottom wrapper */
    --text-color: #333;
}

body {
    background-color: var(--white);
    font-family: Arial, sans-serif;
    padding: 20px;
    margin: 0;
}

.container {
    max-width: 1000px;
    margin: 0 auto;
    color: var(--text-color);
}

/* Header Styling */
.header {
    font-weight: bold;
    text-align: left;
    margin-bottom: 15px;
    color: var(--dark-gray);
    font-size: 14px;
}

/* Primary Containers Layout (Flexbox) */
.primary-containers-wrapper {
    display: flex;
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    flex: 1;
    background-color: var(--white);
    border: 1px solid var(--main-border);
    border-radius: 4px;
    padding: 15px;
    display: flex;
    flex-direction: column;
}

/* Highlighted (Selfie) Card - Blue border and shadow */
.selfie-card {
    border: 2px solid var(--active-blue);
    box-shadow: 0 0 5px rgba(0, 123, 255, 0.2);
}

.card-header {
    font-weight: bold;
    margin-bottom: 15px;
    text-align: center;
    color: var(--dark-gray);
    font-size: 16px;
}

/* Pie Chart Area Styling */
.chart-area {
    display: flex;
    justify-content: center;
    align-items: center;
    margin-bottom: 15px;
}

.pie-chart {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    /* Simple solid blue ring to mimic the icon */
    background: var(--active-blue);
    box-shadow: 0 0 0 30px var(--white) inset; /* Creates the inner hole */
    border: 1px solid var(--medium-gray);
}

/* Button Group Styling */
.button-group {
    display: flex;
    gap: 5px;
    margin-bottom: 15px;
}

.btn {
    padding: 8px 15px;
    border: 1px solid var(--main-border);
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    background-color: var(--light-gray);
    color: var(--text-color);
    flex-grow: 1;
    text-align: center;
}

/* Active/Highlighted Button (Left) */
.btn.active {
    background-color: var(--active-blue);
    color: var(--white);
    border-color: var(--active-blue);
}

/* Helper for the Portrait card's empty space to align tables */
.empty-space {
    height: 36px; /* Adjusted height to compensate for missing button row */
    margin-bottom: 15px;
}

/* Card Table Styling */
.card table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.card table th, .card table td {
    padding: 8px;
    text-align: left;
    border: none;
}

.card table th {
    background-color: var(--light-gray);
    font-weight: bold;
    border-bottom: 1px solid var(--main-border);
}

.card table td {
    border-bottom: 1px solid var(--medium-gray);
}

/* Combination Usage Table (Bottom) Styling */
.combination-table-wrapper {
    background-color: var(--wrapper-bg);
    border: 1px solid var(--main-border);
    padding: 15px;
    border-radius: 4px;
}

.combination-table-wrapper .table-header {
    font-weight: bold;
    color: var(--text-color);
    margin-bottom: 10px;
    text-align: center;
    font-size: 16px;
}

.combination-table-wrapper table {
    width: 100%;
    border-collapse: collapse;
}

.combination-table-wrapper th {
    background-color: var(--header-bg);
    color: var(--white);
    padding: 10px;
    text-align: left;
    font-weight: normal;
}

.combination-table-wrapper td {
    background-color: var(--white);
    padding: 10px;
    text-align: left;
    border-bottom: 1px solid var(--medium-gray);
}

/* Remove last border on combination table rows */
.combination-table-wrapper tbody tr:last-child td {
    border-bottom: none;
}
</style>
@endpush
@section('content')
 <div class="container">
    <header class="header">
        HEADER SECTION: 3 PRIMARY CONTAINERS
    </header>
    <div class="primary-containers-wrapper">
        <div class="card selfie-card">
            <div class="card-header">Selfie ({{ $finalStats['camera']['selfie']['total_count']  ?? 0 }})</div>
            <div class="chart-area">
                <div class="pie-chart"></div>
            </div>
            <div class="button-group">
                <button class="btn btn-left active">Left ({{ $finalStats['camera']['selfie']['left']['total_count'] ?? 0 }})</button>
                <button class="btn btn-right">Right ({{ $finalStats['camera']['selfie']['right']['total_count'] ?? 0 }})</button>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Player</th>
                        <th>Count</th>
                        <th>Combination</th>
                    </tr>
                </thead>
                @php
                    $sides = ['left', 'right'];
                @endphp
                @foreach ($sides as $side)
                    <tbody class="table-{{ $side }} {{ $side === 'right' ? 'd-none' : '' }}">
                        @foreach (data_get($finalStats, "camera.selfie.$side.players", []) as $key => $value)
                            <tr>
                                <td>{{ $key }}</td>
                                <td>{{ data_get($value, 'count', 0) }}</td>
                                @php ($selfie_media = data_get($value, 'media_types',0)); @endphp
                                @if ($selfie_media)
                                    <td><a href="#" class="show-media-details" data_id="{{ $value['player_id'] ?? '' }}" data_type="{{$side}}">{{ $selfie_media }}</a></td>
                                @else
                                    <td>0</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>

        <div class="card portrait-card">
            <div class="card-header">Portrait ({{ $finalStats['camera']['portrait']['total_count'] ?? 0 }})</div>
            <div class="chart-area">
                <div class="pie-chart"></div>
            </div>
            <div class="empty-space"></div>
            <table>
                <thead>
                    <tr>
                        <th>Player</th>
                        <th>Count</th>
                        <th>Combination</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (data_get($finalStats, 'camera.portrait.players', []) as $key => $value)
                        <tr>
                            <td>{{ $key }}</td>
                            <td>{{ data_get($value, 'count', 0) }}</td>
                            @php ($portrait_media = data_get($value, 'media_types',0)); @endphp
                            @if ($portrait_media)
                                <td><a href="#" class="show-media-details" data_id="{{ $value['player_id'] ?? '' }}" data_type="portrait">{{ $portrait_media }}</a></td>
                            @else
                                <td>0</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card filter-card">
            <div class="card-header">Face Filter ({{ $finalStats['filter']['total_count'] ?? 0 }})</div>
            <div class="chart-area">
                <div class="pie-chart"></div>
            </div>
            <div class="button-group">
                <button class="btn btn-compare">Compare</button>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Filter</th>
                        <th>Count</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (data_get($finalStats, 'filter.filters', []) as $key => $value)
                        <tr>
                            <td>{{ $key }}</td>
                            <td>{{ $value ?? 0 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="combination-table-wrapper" style="display:none;">
        <header class="table-header">
            COMBINATION USAGE TABLE (BOTTOM)
        </header>
        <table>
            <thead>
                <tr>
                    <th>Combination</th>
                    <th>Player Name</th>
                    <th>Count</th>

                </tr>
            </thead>
            <tbody id="combination-table-body">
            </tbody>
        </table>
    </div>
</div> 
@endsection
@push('page_scripts')
<script>
    $('.btn-left').on('click', function() {
        $('.btn-right').removeClass('active');
        $(this).addClass('active');

        $('.table-left').removeClass('d-none');     
        $('.table-right').addClass('d-none');
    });
    $('.btn-right').on('click', function() {
        $(this).addClass('active');
        $('.btn-left').removeClass('active');

        $('.table-right').removeClass('d-none');
        $('.table-left').addClass('d-none');
    });
    const analyticsUrl = "{{ route('analytics.data', ['player_id' => ':id','type' => ':type']) }}";
//    $('.show-media-details').on('click', function(e) {
//         e.preventDefault();
//         const playerId = $(this).attr('data_id');
//         const type = $(this).attr('data_type');
//         const analyticsUrl = "{{ route('analytics.data', ['player_id' => ':id', 'type' => ':type']) }}";
//         const finalUrl = analyticsUrl.replace(':id', playerId).replace(':type', type);

//         $.ajax({
//             url: finalUrl,
//             method: 'GET',
//             success: function(data) {

//                 let tbody = $('#combination-table-body');
//                 tbody.empty();   // clear existing rows

//                 if (data.length === 0) {
//                     tbody.append(`<tr><td colspan="3">No combinations found</td></tr>`);
//                     return;
//                 }

//                 data.forEach(item => {
//                     tbody.append(`
//                         <tr>
//                             <td>${item.media_name}</td>
//                             <td>${item.players}</td>
//                             <td>${item.count}</td>
//                         </tr>
//                     `);
//                 });
//             },
//             error: function() {
//                 alert('Failed to fetch media details.');
//             }
//         });
//     });
$('.show-media-details').on('click', function(e) {
    e.preventDefault();

    const playerId = $(this).attr('data_id');
    const type = $(this).attr('data_type');

    let finalUrl = analyticsUrl
        .replace(':id', playerId)
        .replace(':type', type);

    $.ajax({
        url: finalUrl,
        method: 'GET',
        success: function(data) {

            let rows = '';
            if (!data || data.length === 0) {
                rows = `
                    <tr>
                        <td colspan="3" style="text-align:center;">No Combination found.</td>
                    </tr>
                `;
            } else {
                data.forEach(item => {
                    rows += `
                        <tr>
                            <td>${item.media_name}</td>
                            <td>${item.players}</td>
                            <td>${item.count}</td>
                        </tr>
                    `;
                });
            }

            // Fill table body
            $('.combination-table-wrapper table tbody').html(rows);

            // Show the table
            $('.combination-table-wrapper').show();
        },
        error: function() {
            alert('Failed to fetch media details.');
        }
    });
});
</script>
@endpush