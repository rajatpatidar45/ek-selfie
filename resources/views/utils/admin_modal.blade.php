<div class="modal admin-modal fade" id="createAdmin" tabindex="-1" role="dialog" aria-labelledby="createAdminModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h2 class="modal-title" id="createAdminModalLabel">Create admin</h2>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form action="{{ route('admin.store') }}" method="post">
                    @csrf
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="text" class="form-control form-control-lg" placeholder="Name"
                                name="{{ \App\Utils\Constants::USER_NAME }}">
                            <div class="input-group-append">
                                <button class="btn btn-lg btn-default">
                                    <img src="/assests/edit.svg" alt="" width="17">
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="email" class="form-control form-control-lg" placeholder="E-mail"
                                value="" name="{{ \App\Utils\Constants::USER_EMAIL }}">
                            <div class="input-group-append">
                                <button class="btn btn-lg btn-default">
                                    <img src="/assests/edit.svg" alt="" width="17">
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="password" class="form-control form-control-lg" placeholder="Password"
                                value="" name="{{ \App\Utils\Constants::USER_PASSWORD }}">
                            <div class="input-group-append">
                                <button class="btn btn-lg btn-default">
                                    <img src="/assests/edit.svg" alt="" width="17">
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group input-group-lg input_search">
                            <input type="password" class="form-control form-control-lg"
                                placeholder="Repeat Password" value=""
                                name="{{ \App\Utils\Constants::USER_REPEAT_PASSWORD }}">
                            <div class="input-group-append">
                                <button class="btn btn-lg btn-default">
                                    <img src="/assests/edit.svg" alt="" width="17">
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
                <div class="row my-3 justify-content-center">
                    <div class="col-12 text-center">
                        <button class="btn main-btn" type="submit">
                            Save Admin
                        </button>

                        <button type="button" data-bs-dismiss="modal" class="btn bg-danger">Cancel</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
