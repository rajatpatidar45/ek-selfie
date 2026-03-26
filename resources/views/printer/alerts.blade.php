@extends('layouts.app')

@section('content')
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex flex-column gap-2">
                        <div class="card-title">Printer Email Recipients</div>
                        <ul class="nav nav-tabs printer-tabs">
                            <li class="nav-item">
                                <a href="{{ route('printer.index') }}" class="nav-link">Printer Stats</a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('printer.users.index') }}" class="nav-link">Printer Users</a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('printer.alerts.index') }}" class="nav-link active">Printer Email Recipients</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Booth Name</th>
                            <th>Printer Name</th>
                            {{-- <th>Selected User</th> --}}
                            <th>Recipient Emails</th>
                            <th width="160">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($printers as $printer)
                            @php
                                $formId = 'printer-alerts-form-' . $printer->id;
                            @endphp
                            <tr>
                                <td>{{ $printer->booth_name ?: '-' }}</td>
                                <td>{{ $printer->printer_name ?: '-' }}</td>
                                {{-- <td>{{ optional($printer->user)->email ?: '-' }}</td> --}}
                                <td style="min-width: 340px;">
                                    <form id="{{ $formId }}"
                                        action="{{ route('printer.alerts.update', ['printer' => $printer->id]) }}"
                                        method="POST" class="d-none">
                                        @csrf
                                        <input type="hidden" name="printer_id" value="{{ $printer->id }}">
                                    </form>
                                    <div class="form-group mb-2">
                                        <input type="text" name="alert_emails"
                                            form="{{ $formId }}"
                                            value="{{ old('alert_emails', $printer->alert_emails) }}"
                                            class="form-control @if ($errors->printerAlerts->has('alert_emails') && (string) old('printer_id') === (string) $printer->id) is-invalid @endif"
                                            placeholder="name@example.com, second@example.com">
                                        @if ($errors->printerAlerts->has('alert_emails') && (string) old('printer_id') === (string) $printer->id)
                                            <div class="invalid-feedback d-block">
                                                {{ $errors->printerAlerts->first('alert_emails') }}
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="align-middle">
                                    <button type="submit" form="{{ $formId }}" class="btn theme-color btn-sm">Save</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">No printers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
