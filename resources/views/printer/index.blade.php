@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h3 class="mb-3">Printer Stats</h3>
    <p id="printer-status-message" class="text-muted mb-3">Loading printer stats...</p>

    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Printer Name</th>
                    <th>Status</th>
                    <th>Total Pages</th>
                    <th>Remaining Pages</th>
                    <th>Last Updated</th>
                </tr>
            </thead>
            <tbody id="printer-stats-body">
                @forelse (($printers ?? []) as $printer)
                    @php
                        $isOnline = (string) $printer->status === '1';
                    @endphp
                    <tr>
                        <td>{{ $printer->printer_name }}</td>
                        <td>
                            <span class="printer-status">
                                <span class="printer-status-dot {{ $isOnline ? 'online' : 'offline' }}"></span>
                                <span>{{ $isOnline ? 'Online' : 'Offline' }}</span>
                            </span>
                        </td>
                        <td>{{ $printer->total_pages }}</td>
                        <td>{{ $printer->remaining_pages }}</td>
                        <td>{{ optional($printer->updated_at)->format('Y-m-d H:i:s') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted">No printer heartbeat received yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('page_css')
<style>
    .printer-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .printer-status-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
    }

    .printer-status-dot.online {
        background: #28a745;
    }

    .printer-status-dot.offline {
        background: #dc3545;
    }
</style>
@endpush

@push('page_scripts')
<script>
    (function () {
        const tableBody = document.getElementById('printer-stats-body');
        const statusMessage = document.getElementById('printer-status-message');

        function formatDate(value) {
            if (!value) return '-';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return '-';
            return date.toLocaleString();
        }

        function renderRows(printers) {
            if (!Array.isArray(printers) || printers.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No printer heartbeat received yet.</td></tr>';
                statusMessage.textContent = 'No active printer data found.';
                return;
            }

            const rows = printers.map(function (printer) {
                const printerName = printer && printer.printer_name ? printer.printer_name : '-';
                const isOnline = printer && String(printer.status) === '1';
                const totalPages = printer && printer.total_pages !== undefined ? printer.total_pages : '-';
                const remainingPages = printer && printer.remaining_pages !== undefined ? printer.remaining_pages : '-';

                return `
                    <tr>
                        <td>${printerName}</td>
                        <td>
                            <span class="printer-status">
                                <span class="printer-status-dot ${isOnline ? 'online' : 'offline'}"></span>
                                <span>${isOnline ? 'Online' : 'Offline'}</span>
                            </span>
                        </td>
                        <td>${totalPages}</td>
                        <td>${remainingPages}</td>
                        <td>${formatDate(printer ? printer.updated_at : null)}</td>
                    </tr>
                `;
            }).join('');

            tableBody.innerHTML = rows;
            statusMessage.textContent = 'Last refresh: ' + new Date().toLocaleTimeString();
        }

        async function fetchPrinterStats() {
            try {
                const response = await fetch('/api/printer-agents/stats', {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' }
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const payload = await response.json();
                const printers = Array.isArray(payload.data)
                    ? payload.data
                    : (payload.data && Array.isArray(payload.data.data) ? payload.data.data : []);

                renderRows(printers);
            } catch (error) {
                statusMessage.textContent = 'Failed to load printer stats. Retrying...';
            }
        }

        fetchPrinterStats();
        setInterval(fetchPrinterStats, 5000);
    })();
</script>
@endpush
