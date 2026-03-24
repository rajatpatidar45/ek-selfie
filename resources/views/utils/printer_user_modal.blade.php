<div class="modal admin-modal fade" id="createPrinterUser" tabindex="-1" role="dialog"
    aria-labelledby="createPrinterUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header align-items-center">
                <h2 class="modal-title" id="createPrinterUserLabel">Create Printer User</h2>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form action="{{ route('printer.users.store') }}" method="post">
                    @csrf
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="text" class="form-control form-control-lg" placeholder="Name"
                                name="{{ \App\Utils\Constants::USER_NAME }}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="email" class="form-control form-control-lg" placeholder="E-mail"
                                name="{{ \App\Utils\Constants::USER_EMAIL }}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="password" class="form-control form-control-lg" placeholder="Password"
                                name="{{ \App\Utils\Constants::USER_PASSWORD }}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="password" class="form-control form-control-lg"
                                placeholder="Repeat Password" name="{{ \App\Utils\Constants::USER_REPEAT_PASSWORD }}"
                                required>
                        </div>
                    </div>

                    <div class="form-group text-center">
                        <button class="btn main-btn" type="submit">
                            Save Printer User
                        </button>

                        <button type="button" data-bs-dismiss="modal" class="btn bg-danger">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
