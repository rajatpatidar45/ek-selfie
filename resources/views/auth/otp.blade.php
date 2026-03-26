
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ config('app.name') }}</title>
    @include('layouts.favicon')

    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.14.0/css/all.min.css"
        integrity="sha512-1PKOgIY59xJ8Co8+NE6FZ+LOAZKjy+KY8iq0G4B3CyeY6wYHN3yt9PW0XpSriVlkMXe40PTKnXrLnZ9+fkDaog=="
        crossorigin="anonymous" />

    @vite(['resources/css/app.css'])


</head>

<body class="hold-transition login-page">
    <div class="login-box">
        <div class="login-logo">
            <a><b>{{ __('Proximus') }}</b></a>
        </div>
        <div class="card">
            <div class="card-header text-center">
                <p class="m-0">Two-Factor Authentication</p> 
            </div>
            <div class="card-body login-card-body">     
                @if (session('resent'))
                    <div class="alert alert-success" role="alert">
                        <p class="alert-message mb-0">{{ __('New code has been sent to your email.') }}</p>
                    </div>
                @endif
                <p>Your account is protected with two-factor authentication. We've sent you an email with code. Please enter the code below.</p>
                <p id="time-label">Time remaining: <span id="time"></span></p>
                <p id="countdown-timer"></p>

                <form method="POST" action="{{ route('2fa.verify') }}">
                    @csrf
                    <div class="mb-3">
                        {{-- <label class="form-label">{{ __('Two-Factor Code') }}</label> --}}
                        <input type="number" placeholder="Two-Factor Code" class="form-control @error('otp') is-invalid @enderror" name="otp" required autocomplete="off">
                        @error('otp')
                            <span class="invalid-feedback" role="alert">
                                <p>{{ $message }}</p>
                            </span>
                        @enderror
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            {{ __('Continue') }}
                        </button>
                    </div>
                </form>
                <div class="row mb-0">
                    <div class="col-md-12 d-grid">
                        <form class="d-inline" method="POST" action="{{ route('2fa.resend') }}">
                            @csrf
                            <button type="submit" class="btn btn-link p-0 m-0">{{ __('Click here to request another') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>
    <!-- /.login-box -->
    @vite(['resources/js/app.js'])
</body>
<script>
    var timeLeft = @json($remainingTime); 
    if (timeLeft <= 0) {
            clearInterval(countdown);
            document.getElementById('time-label').style.display = 'none';
            document.getElementById('countdown-timer').textContent = 'OTP has expired, please request a new one';
            document.getElementById('countdown-timer').classList.add('text-danger');
        }
    function formatTime(seconds) {
        var minutes = Math.floor(seconds / 60);
        var seconds = seconds % 60;
        return minutes.toString().padStart(2, '0') + ':' + seconds.toString().padStart(2, '0');
    }
    var countdown = setInterval(function() {
        // Update the timer display
        document.getElementById('time').textContent = formatTime(timeLeft);
         if (timeLeft <= 0) {
            clearInterval(countdown);
            document.getElementById('time-label').style.display = 'none';
            document.getElementById('countdown-timer').textContent = 'OTP has expired, please request a new one';
            document.getElementById('countdown-timer').classList.add('text-danger');
        }
          // Decrease time by 1 second
        timeLeft--;
    }, 1000);
   
</script>
</html>
