@extends('layouts.app')
@push('page_css')
<style>

.analytics-page{
    padding: 0px !important;
}
.combination,
.primary-containers-wrapper{
    padding: 20px !important;
}
/* Header Styling */
.header {
    font-weight: bold;
    text-align: left;
    margin-bottom: 15px;
    color: #000;
    float: left;
    font-size: 1.1rem;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: space-between; 
    align-items: center;    
}
.header-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}
.kiosk-toggle-group {
    display: inline-flex;
    border-radius: 0.375rem;
    overflow: hidden;
}
.kiosk-toggle-group .btn {
    padding: 5px 10px;
    font-size: 12px;
    font-weight: bold;
    border: 1px solid #dee2e6;
    background-color: #fff;
    color: #6c757d;
    cursor: pointer;
    transition: all 0.2s ease;
    margin: 0;
    display: inline-block;
}
.kiosk-toggle-group .btn + .btn {
    margin-left: -1px;
}
.kiosk-toggle-group .btn.active {
    background-color: #40c1e1;
    color: #fff;
    border-color: #40c1e1;
}
.kiosk-toggle-group .btn-left {
    border-right: none;
    border-radius: 0.375rem 0 0 0.375rem;
}
.kiosk-toggle-group .btn-right {
    border-radius: 0 0.375rem 0.375rem 0;
}
.header p{
    margin-bottom: 0px;
    padding: 15px 10px 15px 20px
}
.header .btn{
    margin-right: 20px;
}
.header .kiosk-toggle-group .btn{
    margin-right: 0 !important;
}

/* Primary Containers Layout (Flexbox) */
.primary-containers-wrapper {
    display: flex;
    gap: 10px;
}
@media (max-width: 992px) {
    .primary-containers-wrapper {
        flex-direction: column;
    }
    .primary-containers-wrapper .card.col-3,
    .primary-containers-wrapper .card.col-4,
    .primary-containers-wrapper .card.col-6 {
        flex-basis: auto;
        width: 100%;
    }
}

.card {
    flex: 1;
    background-color: #ffffff;
    border: 1px solid #bbbbbb;
    border-radius: 4px;
    padding: 15px;
    display: flex;
    flex-direction: column;
}
.primary-containers-wrapper .card {
    flex: 0 0 auto;
}
.primary-containers-wrapper .card.col-3 {
    flex-basis: calc(25% - 10px);
}
.primary-containers-wrapper .card.col-4 {
    flex-basis: calc(33.3333% - 10px);
}
.primary-containers-wrapper .card.col-6 {
    flex-basis: calc(50% - 10px);
}
.card-content{
    padding-top: 15px;
}

/* Highlighted (Selfie) Card - Blue border and shadow */
.selfie-card {
    border: 2px solid #007bff;
    box-shadow: 0 0 5px rgba(0, 123, 255, 0.2);
}

.card-header {
    font-weight: bold;
    margin-bottom: 15px;
    text-align: center;
    color: #444444;
    font-size: 16px;
}

/* Pie Chart Area Styling */
.chart-area {
    display: flex;
    justify-content: center;
    align-items: center;
    margin-bottom: 15px;
    width: 80px;
    height: 80px;
    border-radius: 50%;
    margin: auto;
    background-color: #40c1e1;
}

.pie-chart {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    /* Simple solid blue ring to mimic the icon */
    background: #007bff;
    box-shadow: 0 0 0 30px #ffffff inset; /* Creates the inner hole */
    border: 1px solid  #e0e0e0;
}

/* Button Group Styling */


/* Helper for the Portrait card's empty space to align tables */
.empty-space {
    height: 36px; /* Adjusted height to compensate for missing button row */
    margin-bottom: 15px;
}

/* Card Table Styling */
.custom-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    border: 1px solid #bbbbbb;
}

.custom-table th, 
.custom-table td {
    padding: 12px;
    text-align: left;
    border: 1px solid #bbbbbb;
}

.custom-table th {
    font-weight: bold;
    color: #333;
}

.custom-table tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.02);
}

.custom-table tbody tr:nth-child(even) {
    background-color: rgba(0, 0, 0, 0.01);
}

/* Combination Usage Table (Bottom) Styling */
.combination-table-wrapper,
.position-table-wrapper {
    background-color: #f5f5f5;
    border: 1px solid #bbbbbb;
    padding: 15px;
    border-radius: 4px;
}

.combination-table-wrapper .table-header,
.position-table-wrapper .table-header {
    font-weight: bold;
    color: #333;
    margin-bottom: 10px;
    text-align: center;
    font-size: 16px;
}

.combination-table-wrapper table,
.position-table-wrapper table {
    width: 100%;
    border-collapse: collapse;
}

.combination-table-wrapper th,
.position-table-wrapper th {
    background-color: #5a5a5a;
    color: #ffffff;
    padding: 10px;
    text-align: left;
    font-weight: normal;
}

.combination-table-wrapper td,
.position-table-wrapper td {
    background-color: #ffffff;
    padding: 10px;
    text-align: left;
    border-bottom: 1px solid #e0e0e0;
}

/* Remove last border on bottom table rows */
.combination-table-wrapper tbody tr:last-child td,
.position-table-wrapper tbody tr:last-child td {
    border-bottom: none;
}
.card-header{
    padding: 16px 20px !important;
}

.primary-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
     padding: 13px 20px !important;
    border-bottom: 1px solid #dee2e6;
}

.primary-header .header-title {
    font-size: 16px;
    font-weight: bold;
    color: #212529;
}

.primary-header .header-actions {
    display: flex;
    align-items: center;
}

.primary-header .button-group {
    display: inline-flex;
    border-radius: 0.375rem;
    overflow: hidden;
}

.primary-header .button-group .btn {
    padding: 5px 10px;
    font-size: 12px;
    font-weight: bold;
    border: 1px solid #dee2e6;
    background-color: #fff;
    color: #6c757d;
    cursor: pointer;
    transition: all 0.2s ease;
}

.primary-header .button-group .btn.active {
    background-color: #40c1e1;
    color: #fff;
    border-color: #40c1e1;
}

.primary-header .button-group .btn-left {
    border-right: none;
    border-radius: 0.375rem 0 0 0.375rem;
}

.primary-header .button-group .btn-right {
    border-radius: 0 0.375rem 0.375rem 0;
}
.chart-icon{
    padding-top: 10px;
}
.table-scroll-wrapper {
    max-height: 300px;
    overflow-y: auto;
}
.table-scroll-wrapper table {
    margin-bottom: 0;
}
.table-scroll-wrapper thead th {
    position: sticky;
    top: 0;
    background: #f8f9fa;
    z-index: 10;
    border-bottom: 2px solid #dee2e6;
    padding: 12px 15px;
    font-weight: 600;
}

.table-scroll-wrapper tbody tr:hover {
    background-color: #f5f5f5;
}

.table-scroll-wrapper tbody td {
    padding: 10px 15px;
}

.kiosk-toggle-group .btn:hover{
    border: 1px solid #dee2e6 !important; 
}
.kiosk-toggle-group .btn{
    padding: 8px 20px;
    font-size: 14px !important;
}
.analytics-page {
    position: relative;
}
.analytics-loader {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 2000;
    pointer-events: none;
}
.analytics-loader .loader-box {
    padding: 8px 12px;
    font-weight: 600;
    color: #2b6d84;
}

</style>
@endpush
@section('content')
<div class="col-12">
    <div class="card analytics-page">
           <header class="header">
               <p>Analytics</p>
               <span class="header-actions">
                    @php
                        $isKioskMode = request()->boolean('is_kiosk_mode');
                        $kioskQuery = array_merge(request()->except(['page', 'is_kiosk_mode']), ['is_kiosk_mode' => 1]);
                        $allQuery = request()->except(['page', 'is_kiosk_mode']);
                    @endphp
                    <div class="kiosk-toggle-group" role="group" aria-label="Analytics mode">
                        <a href="{{ route('analytics.index', $allQuery) }}" class="btn btn-left {{ $isKioskMode ? '' : 'active' }}">
                            Default
                        </a>
                        <a href="{{ route('analytics.index', $kioskQuery) }}" class="btn btn-right {{ $isKioskMode ? 'active' : '' }}">
                            Kiosk
                        </a>
                    </div>
                    <form id="mainForm" action="{{ route('analytics.index') }}" class="card-tools d-flex align-items-center gap-15">
                        <div class="" id="dateRange">
                            <div class="input-group">
                                <button type="button" class="form-control float-right px-5 text-left" id="daterange-btn">
                                    <i class="far fa-calendar-alt "></i>
                                    <span >Select Date</span> <i class="fas fa-caret-down float-right pt-1"></i>
                                </button>
                            </div>
                            <input type="hidden" id="reportrange" name="dateRange" value="{{ request()->query('dateRange') }}"/>
                            @if ($isKioskMode)
                                <input type="hidden" name="is_kiosk_mode" value="1"/>
                            @endif
                        </div>
                    </form>
                     <a href="{{ route('analytics.export', request()->query()) }}" class="btn theme-color ml-0">
                        Export
                    </a>
               </span>
           </header>
           <div class="primary-containers-wrapper row">
               @if (!request()->boolean('is_kiosk_mode'))
               <div class="card selfie-card col-4">
                   <div class="primary-header">
                       <div class="header-title">
                           Selfie ({{ $finalStats['camera']['selfie']['total_count']  ?? 0 }})
                       </div>
                       <div class="button-group">
                           <button class="btn btn-left active">Left ({{ $finalStats['camera']['selfie']['left']['total_count'] ?? 0 }})</button>
                           <button class="btn btn-right">Right ({{ $finalStats['camera']['selfie']['right']['total_count'] ?? 0 }})</button>
                       </div>
                   </div>
                   <div class="chart-icon">
                       <div class="chart-area">
                           <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="50" height="50" x="0" y="0" viewBox="0 0 60 60" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path d="M6.068 37.136a3.647 3.647 0 0 0 2.855 4.275l2.077.411v.035A4.077 4.077 0 0 0 15 46h5.237l3.617 4.267a7.7 7.7 0 0 0 3.953 2.114 5.742 5.742 0 0 1 3.849 2.775l1.9 3.328A3.01 3.01 0 0 0 36.166 60h15.4a2.428 2.428 0 0 0 2.117-3.619l-6.922-12.306a6.558 6.558 0 0 1-.831-2.912l-.8-18.275A4.057 4.057 0 0 0 41.072 19a4.137 4.137 0 0 0-2.072.559V4.143A4.077 4.077 0 0 0 35 0H15a4.077 4.077 0 0 0-4 4.143V18.2l-.641-.128A3.327 3.327 0 0 0 9.624 18a3.634 3.634 0 0 0-2.4 6.352 3.578 3.578 0 0 0-1.156 1.984 3.635 3.635 0 0 0 1.179 3.412A3.629 3.629 0 0 0 6.1 31.733a3.669 3.669 0 0 0 1.136 3.4 3.576 3.576 0 0 0-1.168 2.003Zm1.963.382a1.707 1.707 0 0 1 1.909-1.3l1.06.213v3.351l-1.689-.334a1.643 1.643 0 0 1-1.28-1.93Zm1.914-12.092 1.055.21v3.354l-1.683-.351a1.627 1.627 0 0 1-1.286-1.919 1.664 1.664 0 0 1 1.914-1.294Zm.011 5.394 1.044.209v3.361l-1.672-.336a1.643 1.643 0 0 1-.557-2.982 1.574 1.574 0 0 1 1.185-.252ZM13 41.857V40a9.009 9.009 0 0 1 8.155-8.957 3.978 3.978 0 0 0 7.69 0A9.009 9.009 0 0 1 37 40v1.857A2.077 2.077 0 0 1 35 44H15a2.077 2.077 0 0 1-2-2.143Zm19-24.073a2.7 2.7 0 0 0-1.962-1.457 10.6 10.6 0 0 1-4.046-1.372 1.848 1.848 0 0 0-1.984 0 10.6 10.6 0 0 1-4.045 1.372A2.7 2.7 0 0 0 18 17.784V17a7 7 0 0 1 14 0ZM18.6 20.4a1 1 0 0 0 1-1c0-.6.333-1.048.645-1.092A12.7 12.7 0 0 0 25 16.693a12.69 12.69 0 0 0 4.756 1.615c.311.044.644.494.644 1.092a1 1 0 0 0 1 1 .6.6 0 0 1 0 1.2 1 1 0 0 0-.986.835l-.283 1.692a3.013 3.013 0 0 1-1.277 1.994c-.157.107-.325.225-.5.35A6.507 6.507 0 0 1 25 28a6.507 6.507 0 0 1-3.352-1.529 58.224 58.224 0 0 0-.5-.35 3.013 3.013 0 0 1-1.277-1.995l-.283-1.691a1 1 0 0 0-.988-.835.6.6 0 0 1 0-1.2Zm4.4 9.178a4.95 4.95 0 0 0 4 0V30a2 2 0 0 1-4 0Zm28.939 28.209a.412.412 0 0 1-.37.213h-15.4a1.007 1.007 0 0 1-.873-.507l-1.812-3.174 13.726-5.375 4.736 8.417a.412.412 0 0 1-.007.426ZM41.072 21a2.061 2.061 0 0 1 2.065 1.976l.8 18.274a8.543 8.543 0 0 0 1.087 3.806l1.2 2.127-13.975 5.469A7.721 7.721 0 0 0 28.2 50.42a5.684 5.684 0 0 1-2.874-1.507L22.857 46H35a4.077 4.077 0 0 0 4-4.143V23a2.016 2.016 0 0 1 2.072-2ZM20 2h10v1a1 1 0 0 1-1 1h-8a1 1 0 0 1-1-1Zm-5 0h3v1a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3V2h3a2.077 2.077 0 0 1 2 2.143V33.7a10.992 10.992 0 0 0-8-4.644v-.595c.175-.12.345-.238.5-.351s.322-.227.47-.326a5.02 5.02 0 0 0 2.13-3.323l.168-1.007A2.6 2.6 0 0 0 34 21v-4a9 9 0 0 0-18 0v4a2.6 2.6 0 0 0 1.728 2.449l.168 1.006a5.02 5.02 0 0 0 2.13 3.324c.148.1.3.21.47.326s.329.231.5.351v.595A10.992 10.992 0 0 0 13 33.7V4.143A2.077 2.077 0 0 1 15 2ZM8.03 21.326A1.64 1.64 0 0 1 9.624 20a1.425 1.425 0 0 1 .321.03l1.055.21v3.36l-1.689-.344a1.642 1.642 0 0 1-1.281-1.93Z" fill="#ffffff" opacity="1" data-original="#000000" class=""></path><path d="M29 40h-8a1 1 0 0 0 0 2h8a1 1 0 0 0 0-2Z" fill="#ffffff" opacity="1" data-original="#000000" class=""></path></g></svg>
                       </div>
                   </div>
               <div class="card-content">
                    <div class="table-scroll-wrapper">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Player</th>
                                    <th>Count</th>
                                    <!-- <th>Combination</th> -->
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
                                            <!-- @php ($selfie_media = data_get($value, 'media_types',0)); @endphp
                                            @if ($selfie_media)
                                                <td><a href="#" class="show-media-details" data_id="{{ $value['player_id'] ?? '' }}" data_type="{{$side}}">{{ $selfie_media }}</a></td>
                                            @else
                                                <td>0</td>
                                            @endif -->
                                        </tr>
                                    @endforeach
                                </tbody>
                            @endforeach
                        </table>
                    </div>
                </div>
               </div>
               @endif
       
               <div class="card portrait-card {{ request()->boolean('is_kiosk_mode') ? 'col-6' : 'col-4' }}">
                   <div class="card-header">Portrait ({{ $finalStats['camera']['portrait']['total_count'] ?? 0 }})</div>
                    <div class="chart-icon">
                       <div class="chart-area">
                           <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="50" height="50" x="0" y="0" viewBox="0 0 24 24" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path d="M18 2H6a1 1 0 0 0-1 1v18a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1zm-3 2a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1zm-3 3a3 3 0 1 1-3 3 3 3 0 0 1 3-3zm5 13H7v-3.31a6 6 0 0 1 10 0z" data-name="15" fill="#ffffff" opacity="1" data-original="#000000" class=""></path></g></svg>
                       </div>
                   </div>
                   <!-- <div class="empty-space"></div> -->
                   <div class="card-content">
                        <div class="table-scroll-wrapper">
                            <table class="custom-table">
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
                                            <td><a href="#" class="show-position-details" data_id="{{ $value['player_id'] ?? '' }}" data_type="portrait">{{ $key }}</a></td>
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
                   </div>
               </div>
       
               <div class="card filter-card {{ request()->boolean('is_kiosk_mode') ? 'col-6' : 'col-4' }}">
                   <div class="card-header">Face Filter ({{ $finalStats['filter']['total_count'] ?? 0 }})</div>
                    <div class="chart-icon">
                       <div class="chart-area">
                           <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="50" height="50" x="0" y="0" viewBox="0 0 48 48" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path d="M19 18c6.065 0 11 4.935 11 11 0 3.068-1.298 6.017-3.565 8.095C24.405 38.968 21.764 40 19 40s-5.405-1.032-7.444-2.909A11 11 0 0 1 8 29c0-6.066 4.935-11 11-11m0-2c-7.169 0-13 5.83-13 13 0 3.629 1.533 7.116 4.205 9.565A12.95 12.95 0 0 0 19 42c3.264 0 6.39-1.22 8.791-3.434A13.002 13.002 0 0 0 32 29c0-7.17-5.83-13-13-13z" fill="#ffffff" opacity="1" data-original="#000000" class=""></path><path d="M23.647 24.9c-.774 0-1.403.629-1.403 1.404v1.289a1.404 1.404 0 1 0 2.81 0v-1.29c0-.774-.628-1.403-1.407-1.403zM14.888 24.9c-.774 0-1.403.629-1.403 1.404v1.289a1.404 1.404 0 1 0 2.81 0v-1.29c0-.774-.628-1.403-1.407-1.403zM25.717 33.594h.005zm-.737-1.647c-.308 0-.614.135-.822.394-1.16 1.444-2.705 2.06-5.158 2.06-2.457 0-3.998-.616-5.158-2.06a1.052 1.052 0 0 0-1.48-.162 1.056 1.056 0 0 0-.162 1.484c2.048 2.55 4.862 2.847 6.8 2.847s4.748-.296 6.8-2.847a1.056 1.056 0 0 0-.82-1.716zM29.774 7.234a.68.68 0 0 0-.681.681v.655c0 .592-.272 1.134-.692 1.55l-.011.012c-.417.42-.96.691-1.55.691h-.656a.68.68 0 0 0 0 1.362h.655c.592 0 1.134.272 1.55.692l.013.011c.42.417.691.96.691 1.55v.656a.68.68 0 1 0 1.362 0v-.655c0-.592.271-1.134.691-1.55l.012-.012c.417-.42.959-.692 1.55-.692h.655a.68.68 0 0 0 0-1.362h-.654c-.592 0-1.134-.271-1.55-.691l-.013-.012c-.42-.416-.691-.959-.691-1.55v-.655a.68.68 0 0 0-.681-.68zM37.73 15.018a.68.68 0 0 0-.681.681v.655c0 .592-.272 1.134-.692 1.55l-.011.012c-.417.42-.96.691-1.55.691h-.656a.68.68 0 0 0 0 1.362h.655c.592 0 1.134.272 1.55.692l.013.012c.42.416.69.958.69 1.55v.655a.68.68 0 1 0 1.363 0v-.655c0-.592.271-1.134.691-1.55l.012-.012c.416-.42.959-.692 1.55-.692h.655a.68.68 0 0 0 0-1.362h-.655c-.591 0-1.133-.271-1.55-.691l-.012-.012c-.42-.416-.691-.959-.691-1.55v-.655a.68.68 0 0 0-.681-.68z" fill="#ffffff" opacity="1" data-original="#000000" class=""></path></g></svg>
                       </div>
                   </div>
                   <!-- <div class="empty-space"></div> -->
                   <div class="card-content">
                        <div class="table-scroll-wrapper">
                            <table class="custom-table">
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
               </div>
           </div>
            <div class="combination">
                <div class="position-table-wrapper" style="display:none;">
                    <header class="table-header" id="position-table-header">
                        POSITION
                    </header>

                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Position</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody id="position-table-body">
                        </tbody>
                    </table>
                </div>
                <div class="combination-table-wrapper" style="display:none;">
                    <header class="table-header" id="combination-table-header">
                        COMBINATION
                    </header>
                    
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Combination</th>
                                <th>Player Name</th>
                                <!-- <th>Position</th> -->
                                <th>Count</th>
            
                            </tr>
                        </thead>
                        <tbody id="combination-table-body">
                        </tbody>
                    </table>
                </div>
            </div>
        <div class="analytics-loader" id="analytics-loader">
            <div class="loader-box">Loading analytics...</div>
        </div>
    </div>
</div>
@endsection
@push('page_scripts')
<script>
    $('.selfie-card .button-group .btn-left').on('click', function() {
        const group = $(this).closest('.button-group');
        group.find('.btn-right').removeClass('active');
        $(this).addClass('active');

        $('.selfie-card .table-left').removeClass('d-none');     
        $('.selfie-card .table-right').addClass('d-none');
    });
    $('.selfie-card .button-group .btn-right').on('click', function() {
        const group = $(this).closest('.button-group');
        group.find('.btn-left').removeClass('active');
        $(this).addClass('active');

        $('.selfie-card .table-right').removeClass('d-none');
        $('.selfie-card .table-left').addClass('d-none');
    });
    // const analyticsUrl = "{{ route('analytics.data', ['player_id' => ':id','type' => ':type']) }}";
    const analyticsUrl = "{{ route('analytics.data', array_merge(['player_id' => ':id', 'type' => ':type'], request()->query())) }}";
    const positionUrl = "{{ route('analytics.position', array_merge(['player_id' => ':id', 'type' => ':type'], request()->query())) }}";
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
    const playerName = $(this).closest('tr').find('td').first().text().trim().toUpperCase();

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
                        <td colspan="4" style="text-align:center;">No Combination found.</td>
                    </tr>
                `;
            } else {
                data.forEach((item, idx) => {
                    rows += `
                        <tr>
                            <td>${idx + 1}</td>
                            <td>${item.media_name}</td>
                            <td>${item.players}</td>
                            <td>${item.count}</td>
                        </tr>
                    `;
                });
            }

            $('#combination-table-header').text('Analysis of Combination Usage - ' + (playerName || 'PLAYER'));
            // Fill table body
            $('.combination-table-wrapper table tbody').html(rows);

            // Show the table
            $('.combination-table-wrapper').show();
            $('.position-table-wrapper').hide();
        },
        error: function() {
            alert('Failed to fetch media details.');
        }
    });
});

$('.show-position-details').on('click', function(e) {
    e.preventDefault();

    const playerId = $(this).attr('data_id');
    const type = $(this).attr('data_type');
    const playerName = $(this).text().trim().toUpperCase();

    let finalUrl = positionUrl
        .replace(':id', playerId)
        .replace(':type', type);

    const positionLabels = {
        1: 'Portrait-Left-Standing',
        2: 'Portrait-Right-Standing',
        3: 'Portrait-Left-Sitting',
        4: 'Portrait-Right-Sitting',
    };

    $.ajax({
        url: finalUrl,
        method: 'GET',
        success: function(data) {
            let rows = '';
            if (!data || data.length === 0) {
                rows = `
                    <tr>
                        <td colspan="2" style="text-align:center;">No Position data found.</td>
                    </tr>
                `;
            } else {
                data.forEach((item) => {
                    const label = positionLabels[item.position] ? ` (${positionLabels[item.position]})` : '';
                    rows += `
                        <tr>
                            <td>${item.position}${label}</td>
                            <td>${item.count}</td>
                        </tr>
                    `;
                });
            }

            $('#position-table-header').text('Analysis of Position Usage - ' + (playerName || 'PLAYER'));
            $('#position-table-body').html(rows);
            $('.position-table-wrapper').show();
            $('.combination-table-wrapper').hide();
        },
        error: function() {
            alert('Failed to fetch position details.');
        }
    });
});
</script>

<script>
    let form = $('#mainForm');
    $('#reportrange').on('change', function () {
        $('#analytics-loader').show();
        form.submit();
    });
    $('.kiosk-toggle-group .btn').on('click', function () {
        $('#analytics-loader').show();
    });
</script>
@endpush
