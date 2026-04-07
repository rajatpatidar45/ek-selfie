<div class="staging-body">
    <div class="staging-container">
        <div class="header">
            <div class="icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z" />
                </svg>
            </div>
            <h1 class="">You are on {{ $is_kiosk_enabled ? 'Kiosk' : 'Staging' }} Server</h1>
            <p class="subtitle">Please enter your passcode to access the {{ $is_kiosk_enabled ? 'kiosk' : 'staging' }} environment</p>
        </div>
        <form action="{{ route('verifypasscode') }}" method="POST" id="passcodeForm">
            <input type="hidden" name="is_kiosk_type" value="{{ $is_kiosk_enabled }}" />
            <div class="input-group">
                @csrf
                <input type="text" class="passcode-text" name="{{ $is_kiosk_enabled ? 'kiosk_passcode' : 'staging_passcode' }}" id="staging_passcode" placeholder="Enter Passcode"
                     autocomplete="off" autofocus inputmode="numeric" maxlength="4" required value="{{ old($is_kiosk_enabled ? 'kiosk_passcode' : 'staging_passcode') }}"/>
                <span class="text-danger d-block mt-2" id="passcodeError" style="display:none;"></span>
                @error($is_kiosk_enabled ? 'kiosk_passcode' : 'staging_passcode')
                    <span class="text-danger"> <b>{{ $message }}</b> </span>
                @enderror
            </div>
            <button type="submit" id="submitBtn">
                <span class="btn-text">Submit</span>
                <span class="loader d-none" style=""></span>
            </button>
        </form>
        <div class="info-text">
            Access restricted to authorized personnel only
        </div>
    </div>
</div>
