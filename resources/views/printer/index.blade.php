@extends('layouts.app')

@section('content')
    @php
        $isGuestUser = Auth::user() && Auth::user()->role === \App\Utils\Constants::ROLE_GUEST;
    @endphp
    <div class="col-12">
        <div class="card printer-page">
            <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex flex-column gap-2">
                        <div class="card-title">Printer Stats</div>
                        <ul class="nav nav-tabs printer-tabs">
                            <li class="nav-item">
                                <a href="{{ route('printer.index') }}" class="nav-link active">Printer Stats</a>
                            </li>
                            @if (!$isGuestUser)
                            <li class="nav-item">
                                <a href="{{ route('printer.users.index') }}" class="nav-link">Printer Users</a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('printer.alerts.index') }}" class="nav-link">Printer Email Recipients</a>
                            </li>
                            @endif
                        </ul>
                        <p id="printer-status-message" class="text-muted mb-0">Loading printer stats...</p>
                    </div>
                    @if (!$isGuestUser)
                    <div class="card-tools">
                        <button class="btn theme-color" data-bs-toggle="modal" data-bs-target="#createPrinter">
                            Create Printer
                        </button>
                    </div>
                    @endif
                </div>
            </div>

            <div class="card-body">
                <table class="table table-bordered printer-stats-table">
                    <thead>
                        <tr>
                            <th>Booth Name</th>
                            <th>Printer Name</th>
                            <th>Selected User</th>
                            <th>PC Status</th>
                            <th>Printer Status</th>
                            <th>Total Pages</th>
                            <th>Remaining Pages</th>
                            <th>Printer Flow</th>
                            <th>Print Automation</th>
                            <th>Reset Printer</th>
                            @if (!$isGuestUser)
                                <th>Action</th>
                            @endif
                            {{-- <th>Last Updated</th> --}}
                        </tr>
                    </thead>
                    <tbody id="printer-stats-body">
                        @forelse (($printers ?? []) as $printer)
                            @php
                                $isPcOnline = ($printer['pc_status'] ?? 'Offline') === 'Online';
                                $isPrinterOnline = ($printer['printer_status'] ?? 'Offline') === 'Online';
                                $isOutOfPages = (int) ($printer['remaining_pages'] ?? 0) === 0;
                                $isFullPages = (int) ($printer['remaining_pages'] ?? 0) === 400;
                            @endphp
                            <tr>
                                <td>{{ $printer['booth_name'] ?? '-' }}</td>
                                <td>{{ $printer['printer_name'] ?? '-' }}</td>
                                <td>{{ $printer['selected_user'] ?? 'null' }}</td>
                                <td>
                                    <span class="printer-status">
                                        <span class="printer-status-dot {{ $isPcOnline ? 'online' : 'offline' }}"></span>
                                        <span>{{ $isPcOnline ? 'Online' : 'Offline' }}</span>
                                    </span>
                                </td>
                                <td>
                                    <span class="printer-status">
                                        <span
                                            class="printer-status-dot {{ $isPrinterOnline ? 'online' : 'offline' }}"></span>
                                        <span>{{ $isPrinterOnline ? 'Online' : 'Offline' }}</span>
                                    </span>
                                </td>
                                <td>{{ $printer['total_pages'] ?? '-' }}</td>
                                <td>{{ $printer['remaining_pages'] ?? '-' }}</td>
                                <td>
                                    <label class="toggle-wrap">
                                        <input type="checkbox" class="toggle-switch" data-printer-id="{{ $printer['id'] }}"
                                            data-field="print_module_active"
                                            data-force-disabled="{{ $isOutOfPages ? '1' : '0' }}"
                                            {{ !empty($printer['print_module_active']) ? 'checked' : '' }}
                                            {{ $isOutOfPages ? 'disabled' : '' }}>
                                        <span class="toggle-slider" aria-hidden="true"></span>
                                    </label>
                                </td>
                                <td>
                                    <label class="toggle-wrap">
                                        <input type="checkbox" class="toggle-switch" data-printer-id="{{ $printer['id'] }}"
                                            data-field="automation_enabled"
                                            data-force-disabled="{{ $isOutOfPages ? '1' : '0' }}"
                                            {{ !empty($printer['automation_enabled']) ? 'checked' : '' }}
                                            {{ $isOutOfPages ? 'disabled' : '' }}>
                                        <span class="toggle-slider" aria-hidden="true"></span>
                                    </label>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm printer-reset-btn theme-btn"
                                        {{ (!empty($printer['reset_flag']) || !$isPcOnline || $isFullPages) ? 'disabled' : '' }}
                                        data-pc-online="{{ $isPcOnline ? '1' : '0' }}"
                                        data-remaining-pages="{{ (int) ($printer['remaining_pages'] ?? 0) }}"
                                        data-printer-id="{{ $printer['id'] }}"
                                        data-field="reset_flag">
                                        Reset
                                    </button>
                                </td>
                                @if (!$isGuestUser)
                                <td>
                                    <button type="button" class="btn btn-danger btn-sm delete-data printer-action-btn"
                                        onclick="ConfirmForDeletePrinter('{{ route('printer.destroy', ['printer' => $printer['id']]) }}')">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                                @endif
                                {{-- <td>{{ optional($printer->updated_at)->format('Y-m-d H:i:s') }}</td> --}}
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isGuestUser ? 10 : 11 }}" class="text-center text-muted">No printer heartbeat received yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div id="printer-page-loader-overlay" class="printer-page-loader-overlay d-none" aria-live="polite"
            aria-busy="true">
            <span class="page-loader-spinner" aria-hidden="true"></span>
        </div>
    </div>

    @if (!$isGuestUser)
        @include('utils.printer_modal')
    @endif
@endsection

@push('page_scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tableBody = document.getElementById('printer-stats-body');
            const statusMessage = document.getElementById('printer-status-message');
            const pageLoaderOverlay = document.getElementById('printer-page-loader-overlay');
            const csrfToken = '{{ csrf_token() }}';
            const printerDestroyRouteTemplate = '{{ route('printer.destroy', ['printer' => '__PRINTER_ID__']) }}';
            const createPrinterModalElement = document.getElementById('createPrinter');
            const createPrinterModal = createPrinterModalElement ? new bootstrap.Modal(createPrinterModalElement) : null;
            const createPrinterForm = document.getElementById('createPrinterForm');
            const createPrinterSubmit = document.getElementById('createPrinterSubmit');
            let isToggleUpdating = false;

            window.ConfirmForDeletePrinter = function(url) {
                Swal.fire({
                    title: "Are you sure?",
                    text: "All activities related to this printer will be stopped permanently!",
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
                            _token: csrfToken
                        },
                        success: function() {
                            window.location.reload();
                        },
                        error: function() {
                            Swal.fire("Something went wrong!", "", "error");
                        }
                    });
                });
            };

            @if ($errors->createPrinter->has('booth_name') || $errors->createPrinter->has('printer_name') || $errors->createPrinter->has('user_id'))
                if (createPrinterModal) {
                    createPrinterModal.show();
                }
            @endif

            function clearCreatePrinterErrors() {
                if (!createPrinterForm) return;

                createPrinterForm.querySelectorAll('.is-invalid').forEach(function(element) {
                    element.classList.remove('is-invalid');
                });

                createPrinterForm.querySelectorAll('[data-field-error]').forEach(function(element) {
                    element.textContent = '';
                    element.classList.add('d-none');
                });
            }

            function showCreatePrinterErrors(errors) {
                if (!createPrinterForm || !errors) return;

                Object.keys(errors).forEach(function(field) {
                    const input = createPrinterForm.querySelector(`[name="${field}"]`);
                    const errorBox = createPrinterForm.querySelector(`[data-field-error="${field}"]`);
                    const message = Array.isArray(errors[field]) ? errors[field][0] : errors[field];

                    if (input) {
                        input.classList.add('is-invalid');
                    }

                    if (errorBox) {
                        errorBox.textContent = message;
                        errorBox.classList.remove('d-none');
                    }
                });
            }

            function setStatusMessage(message) {
                if (!statusMessage) return;
                statusMessage.textContent = message;
            }

            function setLoading(isLoading) {
                if (!pageLoaderOverlay) return;
                pageLoaderOverlay.classList.toggle('d-none', !isLoading);
            }

            function setAllTogglesDisabled(isDisabled) {
                tableBody.querySelectorAll('.toggle-switch').forEach(function(toggle) {
                    if (isDisabled) {
                        toggle.disabled = true;
                        return;
                    }

                    toggle.disabled = toggle.getAttribute('data-force-disabled') === '1';
                });
            }

            function formatAppTimezoneTime(serverTime, appTimezone) {
                if (!serverTime || !appTimezone) {
                    return null;
                }

                const date = new Date(serverTime);
                if (Number.isNaN(date.getTime())) {
                    return null;
                }

                return new Intl.DateTimeFormat(undefined, {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                    timeZone: appTimezone,
                }).format(date);
            }

            function renderRows(printers, serverTime, appTimezone) {
                if (!Array.isArray(printers) || printers.length === 0) {
                    tableBody.innerHTML =
                        '<tr><td colspan="{{ $isGuestUser ? 10 : 11 }}" class="text-center text-muted">No printer heartbeat received yet.</td></tr>';
                    setStatusMessage('No active printer data found.');
                    return;
                }

                const rows = printers.map(function(printer) {
                    const printerName = printer && printer.printer_name ? printer.printer_name : '-';
                    const boothName = printer && printer.booth_name ? printer.booth_name : '-';
                    const selectedUser = printer && printer.selected_user ? printer.selected_user : 'null';
                    const isPcOnline = printer && printer.pc_status === 'Online';
                    const isPrinterOnline = printer && printer.printer_status === 'Online';
                    const totalPages = printer && printer.total_pages !== undefined ? printer.total_pages : '-';
                    const remainingPages = printer && printer.remaining_pages !== undefined ? printer
                        .remaining_pages : '-';
                    const isOutOfPages = Number(remainingPages) === 0;
                    const isFullPages = Number(remainingPages) === 400;
                    const printerId = printer && printer.id ? printer.id : '';
                    const printFlowActive = !!(printer && printer.print_module_active);
                    const automationEnabled = !!(printer && printer.automation_enabled);
                    const resetFlag = !!(printer && printer.reset_flag);
                    const deleteUrl = printerDestroyRouteTemplate.replace('__PRINTER_ID__', printerId);
                    return `
                    <tr>
                        <td>${boothName}</td>
                        <td>${printerName}</td>
                        <td>${selectedUser}</td>
                        <td>
                            <span class="printer-status">
                                <span class="printer-status-dot ${isPcOnline ? 'online' : 'offline'}"></span>
                                <span>${isPcOnline ? 'Online' : 'Offline'}</span>
                            </span>
                        </td>
                        <td>
                            <span class="printer-status">
                                <span class="printer-status-dot ${isPrinterOnline ? 'online' : 'offline'}"></span>
                                <span>${isPrinterOnline ? 'Online' : 'Offline'}</span>
                            </span>
                        </td>
                        <td>${totalPages}</td>
                        <td>${remainingPages}</td>
                        <td>
                            <label class="toggle-wrap">
                                <input type="checkbox" class="toggle-switch" data-printer-id="${printerId}" data-field="print_module_active" data-force-disabled="${isOutOfPages ? '1' : '0'}" ${printFlowActive ? 'checked' : ''} ${isOutOfPages ? 'disabled' : ''}>
                                <span class="toggle-slider" aria-hidden="true"></span>
                            </label>
                        </td>
                        <td>
                            <label class="toggle-wrap">
                                <input type="checkbox" class="toggle-switch" data-printer-id="${printerId}" data-field="automation_enabled" data-force-disabled="${isOutOfPages ? '1' : '0'}" ${automationEnabled ? 'checked' : ''} ${isOutOfPages ? 'disabled' : ''}>
                                <span class="toggle-slider" aria-hidden="true"></span>
                            </label>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm printer-reset-btn theme-btn" data-printer-id="${printerId}" data-field="reset_flag" data-pc-online="${isPcOnline ? '1' : '0'}" data-remaining-pages="${Number.isFinite(Number(remainingPages)) ? Number(remainingPages) : ''}" ${(resetFlag || !isPcOnline || isFullPages) ? 'disabled' : ''}>
                                Reset
                            </button>
                        </td>
                        @if (!$isGuestUser)
                        <td>
                            <button type="button" class="btn btn-danger btn-sm delete-data printer-action-btn" onclick="ConfirmForDeletePrinter('${deleteUrl}')">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    @endif
                        {{-- <td>${formatDate(printer ? printer.updated_at : null)}</td> --}}
                    </tr>
                `;
                }).join('');

                tableBody.innerHTML = rows;
                const refreshTime = formatAppTimezoneTime(serverTime, appTimezone);
                setStatusMessage('Last refresh: ' + (refreshTime || 'Unavailable'));
            }

            async function updateToggle(printerId, field, value) {
                const response = await fetch('{{ route('printer.update') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        id: Number(printerId),
                        field: field,
                        value: value ? 1 : 0,
                    }),
                });

                const payload = await response.json().catch(function() {
                    return {};
                });

                if (!response.ok) {
                    const errorMessage = payload && payload.message ? payload.message :
                        'Failed to update printer setting.';
                    throw new Error(errorMessage);
                }

                return payload;
            }

            tableBody.addEventListener('change', async function(event) {
                const target = event.target;

                if (!target || !target.classList.contains('toggle-switch')) {
                    return;
                }

                if (isToggleUpdating) {
                    target.checked = !target.checked;
                    return;
                }

                const printerId = target.getAttribute('data-printer-id');
                const field = target.getAttribute('data-field');
                const nextValue = target.checked;

                if (!printerId || !field) {
                    target.checked = !nextValue;
                    return;
                }

                isToggleUpdating = true;
                setAllTogglesDisabled(true);
                setLoading(true);

                try {
                    await updateToggle(printerId, field, nextValue);
                    setStatusMessage('Updating and refreshing printer data...');
                    await fetchPrinterStats(false);
                    setStatusMessage('Updated ' + field.replaceAll('_', ' ') + ' for printer #' +
                        printerId + '.');
                } catch (error) {
                    target.checked = !nextValue;
                    setStatusMessage(error.message || 'Failed to update printer setting.');
                } finally {
                    isToggleUpdating = false;
                    setAllTogglesDisabled(false);
                    setLoading(false);
                }
            });

            tableBody.addEventListener('click', async function(event) {
                const target = event.target.closest('.printer-reset-btn');

                if (!target || isToggleUpdating || target.disabled || target.getAttribute('data-pc-online') === '0' || Number(target.getAttribute('data-remaining-pages')) === 400) {
                    return;
                }

                const printerId = target.getAttribute('data-printer-id');
                const field = target.getAttribute('data-field');

                if (!printerId || !field) {
                    return;
                }

                const result = await Swal.fire({
                    title: 'Are you sure?',
                    text: 'Do you want to reset this printer?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, reset it!'
                });

                if (!result.isConfirmed) {
                    return;
                }

                isToggleUpdating = true;
                setLoading(true);

                try {
                    await updateToggle(printerId, field, true);
                    setStatusMessage('Reset request sent for printer #' + printerId + '.');
                    await fetchPrinterStats(false);
                } catch (error) {
                    setStatusMessage(error.message || 'Failed to update printer setting.');
                } finally {
                    isToggleUpdating = false;
                    setLoading(false);
                }
            });

            if (createPrinterForm) {
                createPrinterForm.addEventListener('submit', async function(event) {
                    event.preventDefault();
                    clearCreatePrinterErrors();

                    if (createPrinterSubmit) {
                        createPrinterSubmit.disabled = true;
                    }

                    try {
                        const response = await fetch(createPrinterForm.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: new FormData(createPrinterForm),
                        });

                        const payload = await response.json().catch(function() {
                            return {};
                        });

                        if (response.status === 422) {
                            showCreatePrinterErrors(payload.errors || {});
                            return;
                        }

                        if (!response.ok) {
                            throw new Error(payload.message || 'Failed to create printer.');
                        }

                        if (createPrinterModal) {
                            createPrinterModal.hide();
                        }

                        window.location.reload();
                    } catch (error) {
                        alert(error.message || 'Failed to create printer.');
                    } finally {
                        if (createPrinterSubmit) {
                            createPrinterSubmit.disabled = false;
                        }
                    }
                });
            }

            async function fetchPrinterStats(showLoader = false) {
                if (showLoader) {
                    setLoading(true);
                }

                try {
                    const response = await fetch('{{ route('printer.stats') }}', {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json'
                        }
                    });

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    const payload = await response.json();
                    const printers = Array.isArray(payload.data) ?
                        payload.data :
                        (payload.data && Array.isArray(payload.data.data) ? payload.data.data : []);
                    const serverTime = payload.server_time || null;
                    const appTimezone = payload.app_timezone || null;

                    renderRows(printers, serverTime, appTimezone);
                } catch (error) {
                    setStatusMessage('Failed to load printer stats. Retrying...');
                } finally {
                    if (showLoader) {
                        setLoading(false);
                    }
                }
            }

            fetchPrinterStats(false);
            setInterval(function() {
                fetchPrinterStats(false);
            }, 10000);
        });
    </script>
