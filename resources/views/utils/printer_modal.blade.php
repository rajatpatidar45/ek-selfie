<div class="modal admin-modal fade" id="createPrinter" tabindex="-1" role="dialog"
    aria-labelledby="createPrinterLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header align-items-center">
                <h2 class="modal-title" id="createPrinterLabel">Create Printer</h2>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form action="{{ route('printer.store') }}" method="post" id="createPrinterForm">
                    @csrf
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="text"
                                class="form-control form-control-lg @error('booth_name', 'createPrinter') is-invalid @enderror"
                                placeholder="Booth Name" name="booth_name" value="{{ old('booth_name') }}" required>
                        </div>
                        <div class="text-danger mt-1 small field-error @error('booth_name', 'createPrinter') d-block @else d-none @enderror"
                            data-field-error="booth_name">
                            @error('booth_name', 'createPrinter'){{ $message }}@enderror
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="text"
                                class="form-control form-control-lg @error('printer_name', 'createPrinter') is-invalid @enderror"
                                placeholder="Printer Name" name="printer_name" value="{{ old('printer_name') }}"
                                required>
                        </div>
                        <div class="text-danger mt-1 small field-error @error('printer_name', 'createPrinter') d-block @else d-none @enderror"
                            data-field-error="printer_name">
                            @error('printer_name', 'createPrinter'){{ $message }}@enderror
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <select class="form-select form-select-sm @error('user_id', 'createPrinter') is-invalid @enderror"
                                name="user_id" required>
                                <option value="" disabled {{ old('user_id') ? '' : 'selected' }}>Select Printer User</option>
                                @foreach (($printerUsers ?? []) as $printerUser)
                                    <option value="{{ $printerUser->id }}"
                                        {{ (string) old('user_id') === (string) $printerUser->id ? 'selected' : '' }}>
                                        {{ $printerUser->email }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="text-danger mt-1 small field-error @error('user_id', 'createPrinter') d-block @else d-none @enderror"
                            data-field-error="user_id">
                            @error('user_id', 'createPrinter'){{ $message }}@enderror
                        </div>
                    </div>

                    <div class="form-group text-center">
                        <button class="btn main-btn" type="submit" id="createPrinterSubmit">
                            Save Printer
                        </button>

                        <button type="button" data-bs-dismiss="modal" class="btn bg-danger">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
