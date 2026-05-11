@extends('layouts.app')

@push('page_css')
<style>
    .activity-logs-page .table thead th {
        border-top: 0 !important;
    }

    .activity-logs-page .table.table-bordered {
        border-top: 1px solid #dee2e6 !important;
    }

    #changesModal .table.table-bordered {
        border-top: 1px solid #dee2e6 !important;
    }

    #changesModal .table thead th {
        border-top: 0 !important;
    }
    .activity-logs-page #daterange-btn {
        display: flex;
        align-items: center;
        gap: 6px;
        overflow: hidden;
    }

    .activity-logs-page #daterange-btn span {
        flex: 1 1 auto;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .activity-logs-page #daterange-btn .fa-caret-down {
        margin-left: auto;
    }
</style>
@endpush

@section('content')
<div class="col-12 activity-logs-page">
    <div class="card">
        <div class="card-title p-3">Activity Logs</div>
        <div class="card-header">
            <form id="mainForm" action="{{ route('activity-logs.index') }}" method="GET" class="ml-auto">
                <div class="d-flex justify-content-between align-items-start flex-wrap">
                    <div class="d-flex flex-wrap align-items-center mb-2">
                        <div id="dateRange" class="mr-2 mb-2" style="width: 150px;">
                            <div class="input-group">
                                <button type="button" class="form-control text-left" id="daterange-btn">
                                    <i class="far fa-calendar-alt"></i>
                                    <span>Select Date</span>
                                    <i class="fas fa-caret-down float-right pt-1"></i>
                                </button>
                            </div>
                            <input type="hidden" id="reportrange" name="dateRange" value="{{ request()->query('dateRange') }}"/>
                        </div>

                        <select name="model" class="form-select mr-2 mb-2" style="width: 150px;" onchange="document.getElementById('mainForm').submit()">
                            <option value="">All Models</option>
                            @foreach ($modelOptions as $value => $label)
                                <option value="{{ $value }}" {{ request('model') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>

                        <select name="event" class="form-select mb-2" style="width: 150px;" onchange="document.getElementById('mainForm').submit()">
                            <option value="">All Actions</option>
                            <option value="created" {{ request('event') === 'created' ? 'selected' : '' }}>Created</option>
                            <option value="updated" {{ request('event') === 'updated' ? 'selected' : '' }}>Updated</option>
                            <option value="deleted" {{ request('event') === 'deleted' ? 'selected' : '' }}>Deleted</option>
                        </select>

                        <select name="admin_email" class="form-select ml-2 mb-2" style="width: 150px;" onchange="document.getElementById('mainForm').submit()">
                            <option value="">All Admins</option>
                            @foreach (($adminEmails ?? []) as $email)
                                <option value="{{ $email }}" {{ request('admin_email') === $email ? 'selected' : '' }}>{{ $email }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="d-flex flex-wrap align-items-center">
                        <input
                            type="text"
                            name="search"
                            class="form-control mr-2 mb-2"
                            style="width: 260px; max-width: 100%;"
                            placeholder="Search anything"
                            value="{{ request('search') }}"
                        />

                        <button type="submit" class="btn theme-color mr-2 mb-2">Apply</button>
                        <a href="{{ route('activity-logs.index') }}" class="btn btn-secondary mb-2">Reset</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>User Email</th>
                            <th>Model</th>
                            <th>Target</th>
                            <th>Action</th>
                            <th>Changes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            @php
                                $changes = data_get($log->properties, 'attributes', []);
                                $old = data_get($log->properties, 'old', []);
                                $target = 'Record deleted';
                                if ($log->subject_type === \App\Models\Printer::class && $log->subject) {
                                    $target = 'Printer Name: ' . ($log->subject->printer_name ?? '-') . ' , Booth Name: ' . ($log->subject->booth_name ?? '-');
                                }
                                if ($log->subject_type === \App\Models\User::class && $log->subject) {
                                    $target = 'User Email: ' . ($log->subject->email ?? '-');
                                }
                                if ($log->subject_type === \App\Models\Background::class && $log->subject) {
                                    $target = 'Background Name: ' . ($log->subject->name ?? '-');
                                }
                                if ($log->subject_type === \App\Models\Team::class && $log->subject) {
                                    $target = 'Team Name: ' . ($log->subject->name ?? '-');
                                }
                                if ($log->subject_type === \App\Models\Filter::class && $log->subject) {
                                    $target = 'Filter Name: ' . ($log->subject->name ?? '-');
                                }
                                if ($log->subject_type === \App\Models\Artist::class && $log->subject) {
                                    $target = 'Artist Name: ' . ($log->subject->name ?? '-');
                                }
                                if ($log->subject_type === \App\Models\Video::class && $log->subject) {
                                    $target = 'Video Name: ' . ($log->subject->name ?? '-');
                                }
                                if ($log->subject_type === \App\Models\AppSettings::class && $log->subject) {
                                    $keyMap = [
                                        'is_protected' => 'is_app_protected',
                                        'button_text_color' => 'primary_color',
                                        'button_background_color' => 'primary_button_text',
                                        'app_primary_color' => 'secondary_color',
                                        'app_secondary_color' => 'secondary_button_text',
                                    ];
                                    $originalKey = $log->subject->key ?? '-';
                                    $target = $keyMap[$originalKey] ?? $originalKey;
                                }
                                $eventName = strtolower((string) ($log->event ?? $log->description));
                                $eventLabel = str_contains($eventName, 'restore') ? 'created' : ($log->event ?? $log->description);
                                $actionBadgeClass = 'secondary-color';
                                if (str_contains($eventName, 'create') || str_contains($eventName, 'restore')) {
                                    $actionBadgeClass = 'bg-success';
                                } elseif (str_contains($eventName, 'delete')) {
                                    $actionBadgeClass = 'bg-danger';
                                }
                            @endphp
                            <tr>
                                <td>{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</td>
                                <td>{{ optional($log->causer)->email ?? 'System' }}</td>
                                <td>{{ $log->subject_type === \App\Models\Video::class ? 'Artist Video' : class_basename($log->subject_type) }}</td>
                                <td>{{ $target }}</td>
                                <td><span class="badge {{ $actionBadgeClass }} text-uppercase">{{ $eventLabel }}</span></td>
                                <td>
                                    @if (!empty($changes) || !empty($old))
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary view-change-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#changesModal"
                                            data-event="{{ $eventLabel }}"
                                            data-model-label="{{ $log->subject_type === \App\Models\Video::class ? 'Artist Video' : class_basename($log->subject_type) }}"
                                            data-target-label="{{ $target }}"
                                            data-subject-id="{{ $log->subject_id ?? '-' }}"
                                            data-attributes='@json($changes)'
                                            data-old='@json($old)'
                                        >
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    @else
                                        <small>-</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">No activity found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="changesModal" tabindex="-1" aria-labelledby="changesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="changesModalLabel">Changes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div><strong>Action:</strong> <span id="changesEventLabel">-</span></div>
                    <div><strong>ID:</strong> <span id="changesSubjectIdLabel">-</span></div>
                </div>
                <div class=""><strong>Model:</strong> <span id="changesModelLabel">-</span></div>
                <div class="mb-2"><strong>Target:</strong> <span id="changesTargetLabel">-</span></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Field</th>
                                <th id="changesOldHeader">Old Value</th>
                                <th id="changesNewHeader">New Value</th>
                            </tr>
                        </thead>
                        <tbody id="changesTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('page_scripts')
<script>
    $('#reportrange').on('change', function () {
        $('#mainForm').submit();
    });

    function stringifyValue(value) {
        if (value === null || value === undefined || value === '') {
            return '-';
        }
        if (value === 1 || value === '1' || value === true) {
            return 'true';
        }
        if (value === 0 || value === '0' || value === false) {
            return 'false';
        }
        if (typeof value === 'object') {
            return JSON.stringify(value);
        }
        return String(value);
    }

    function displayFieldName(key) {
        const keyMap = {
            is_protected: 'is_app_protected',
            button_text_color: 'primary_color',
            button_background_color: 'primary_button_text',
            app_primary_color: 'secondary_color',
            app_secondary_color: 'secondary_button_text',
        };

        return keyMap[key] || key;
    }

    $(document).on('click', '.view-change-btn', function () {
        const eventName = $(this).attr('data-event') || '-';
        const modelLabel = $(this).attr('data-model-label') || '-';
        const targetLabel = $(this).attr('data-target-label') || '-';
        const subjectId = $(this).attr('data-subject-id') || '-';
        const attributes = JSON.parse($(this).attr('data-attributes') || '{}');
        const oldValues = JSON.parse($(this).attr('data-old') || '{}');
        const allKeys = Array.from(new Set([...Object.keys(attributes), ...Object.keys(oldValues)]));

        $('#changesEventLabel').text(eventName);
        $('#changesModelLabel').text(modelLabel);
        $('#changesTargetLabel').text(targetLabel);
        $('#changesSubjectIdLabel').text(subjectId);

        const normalizedEvent = String(eventName).toLowerCase();
        const isCreate = normalizedEvent.includes('create') || normalizedEvent.includes('restore');
        const isDelete = normalizedEvent.includes('delete');
        const showOld = !isCreate;
        const showNew = !isDelete;

        $('#changesOldHeader').toggle(showOld);
        $('#changesNewHeader').toggle(showNew);

        let rows = '';
        if (allKeys.length === 0) {
            const colCount = 1 + (showOld ? 1 : 0) + (showNew ? 1 : 0);
            rows = `<tr><td colspan="${colCount}" class="text-center">No changes found.</td></tr>`;
        } else {
            allKeys.forEach((key) => {
                const oldCell = showOld ? `<td>${stringifyValue(oldValues[key])}</td>` : '';
                const newCell = showNew ? `<td>${stringifyValue(attributes[key])}</td>` : '';
                rows += `
                    <tr>
                        <td>${displayFieldName(key)}</td>
                        ${oldCell}
                        ${newCell}
                    </tr>
                `;
            });
        }

        $('#changesTableBody').html(rows);
    });
</script>
@endpush
