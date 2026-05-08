<div class="modal admin-modal fade" id="createAdmin" tabindex="-1" role="dialog" aria-labelledby="createAdminModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header align-items-center">
                <h2 class="modal-title" id="createAdminModalLabel">Create Admin</h2>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form action="{{ route('admin.store') }}" method="post" id="createAdminForm">
                    @csrf
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="text" class="form-control form-control-lg" placeholder="Name"
                                name="{{ \App\Utils\Constants::USER_NAME }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="email" class="form-control form-control-lg" placeholder="E-mail"
                                value="" name="{{ \App\Utils\Constants::USER_EMAIL }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <select class="form-select form-select-sm" name="role" id="create_admin_role">
                                <option value="" disabled selected>Select Role</option>
                                <option value="{{ \App\Utils\Constants::ROLE_GUEST }}" >Guest</option>
                                <option value="{{ \App\Utils\Constants::ROLE_ADMIN }}">Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group d-none" id="guest_printer_group">
                        <div class="input-group input-group-lg input_search">
                            <select class="form-select form-select-sm" name="guest_printer_ids[]" id="guest_printer_id" multiple>
                                @foreach (($printers ?? []) as $printer)
                                    <option value="{{ $printer->id }}">
                                        {{ ($printer->booth_name ?? '-') . ' || ' . ($printer->printer_name ?? '-') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="password" class="form-control form-control-lg" placeholder="Password"
                                value="" name="{{ \App\Utils\Constants::USER_PASSWORD }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="password" class="form-control form-control-lg"
                                placeholder="Repeat Password" value=""
                                name="{{ \App\Utils\Constants::USER_REPEAT_PASSWORD }}">
                        </div>
                    </div>

                    <div class="form-group text-center">
                        <button class="btn main-btn" type="submit" id="create_admin_submit_btn">
                            Save Admin
                        </button>

                        <button type="button" data-bs-dismiss="modal" class="btn bg-danger">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('page_scripts')
    <script type="text/javascript">
        $(function() {
            const roleSelect = $('#create_admin_role');
            const guestPrinterGroup = $('#guest_printer_group');
            const guestPrinterSelect = $('#guest_printer_id');
            const submitButton = $('#create_admin_submit_btn');
            guestPrinterSelect.select2({
                dropdownParent: $('#createAdmin'),
                width: '100%',
                placeholder: 'Select Printer(s)'
            });

            function toggleGuestPrinter() {
                const isGuest = roleSelect.val() === "{{ \App\Utils\Constants::ROLE_GUEST }}";
                guestPrinterGroup.toggleClass('d-none', !isGuest);
                guestPrinterSelect.prop('required', isGuest);
                submitButton.text(isGuest ? 'Save Guest' : 'Save Admin');
                if (!isGuest) {
                    guestPrinterSelect.val(null).trigger('change');
                }
            }

            roleSelect.on('change', toggleGuestPrinter);
            toggleGuestPrinter();
        });
    </script>
@endpush
